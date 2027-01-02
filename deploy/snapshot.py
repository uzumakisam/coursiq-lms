"""Copy a Coursiq SQLite database to a new file. Never replace an existing file."""
import os
import sqlite3
import sys
import tempfile
import time
from contextlib import closing
from pathlib import Path


def verify(db):
    if db.execute("PRAGMA integrity_check").fetchall() != [("ok",)]:
        raise RuntimeError("Database integrity check failed")
    if db.execute("PRAGMA foreign_key_check").fetchone():
        raise RuntimeError("Database contains a broken reference")
    for table in ("migrations", "users", "courses", "course_checkouts"):
        db.execute(f"SELECT 1 FROM {table} LIMIT 1")


def snapshot(source, destination):
    deadline = time.monotonic() + 600

    def progress(status, remaining, total):
        if time.monotonic() > deadline:
            raise TimeoutError("Snapshot exceeded ten minutes")

    uri = source.resolve(strict=True).as_uri() + "?mode=ro"
    with tempfile.TemporaryDirectory(dir=destination.parent) as staging:
        draft = Path(staging) / "snapshot.sqlite"
        with closing(sqlite3.connect(uri, uri=True)) as original, closing(sqlite3.connect(draft)) as copy:
            original.backup(copy, pages=512, progress=progress)
            copy.execute("PRAGMA journal_mode=DELETE")
            verify(copy)
        draft.chmod(0o600)
        os.link(draft, destination)
    print("SQLite snapshot verified.")


if __name__ == "__main__":
    if len(sys.argv) != 3:
        sys.exit("Usage: python3 deploy/snapshot.py SOURCE NEW_DESTINATION")
    snapshot(Path(sys.argv[1]), Path(sys.argv[2]))
