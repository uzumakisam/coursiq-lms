"""CI only. Capture synthetic mail on loopback without logging login details."""
import json
import os
import re
import ssl
import sys
from email import policy
from email.parser import BytesParser
from pathlib import Path
from urllib.error import HTTPError
from urllib.request import Request, urlopen

from aiosmtpd.controller import Controller


class Inbox:
    async def handle_DATA(self, server, session, envelope):
        if envelope.rcpt_tos != [credentials["email"]]:
            return "550 Unexpected recipient"
        message = BytesParser(policy=policy.default).parsebytes(envelope.content)
        self.code = re.search(r"\b[0-9]{8}\b", message.get_body().get_content())[0]
        return "250 Accepted"


def api(path, expected, data=None, token=None):
    headers = {"Accept": "application/json", "Content-Type": "application/json"}
    if token:
        headers["Authorization"] = "Bearer " + token
    request = Request("https://127.0.0.1:8443/api/v1/" + path,
                      json.dumps(data).encode() if data is not None else None, headers)
    try:
        response = urlopen(request, context=context, timeout=15)
    except HTTPError as error:
        response = error
    with response:
        if response.status != expected:
            raise RuntimeError(f"{path} returned {response.status}, expected {expected}")
        if expected < 300:
            assert "no-store" in response.headers["Cache-Control"]
            return json.load(response)["data"] if path != "auth/logout" else None


if __name__ == "__main__":
    assert os.environ.get("GITHUB_ACTIONS") == "true"
    folder = Path(sys.argv[1])
    credentials = json.loads((folder / "login.json").read_text())
    context = ssl.create_default_context(cafile=str(folder / "fullchain.pem"))
    inbox = Inbox()
    server = Controller(inbox, hostname="127.0.0.1", port=10255)
    server.start()
    try:
        assert api("auth/login", 202, credentials) == {"requires_2fa": True}
        credentials["code"] = inbox.code
        token = api("auth/login", 200, credentials)["access_token"]
        api("auth/login", 401, credentials)
        assert api("me", 200, token=token)["email"] == credentials["email"]
        api("auth/logout", 200, {}, token)
        api("me", 401, token=token)
        print("HTTPS login, SMTP delivery to local inbox, replay rejection and logout passed.")
    finally:
        server.stop()
