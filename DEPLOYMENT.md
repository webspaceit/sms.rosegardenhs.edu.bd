# Project deployment

Run `push-project.bat` from the project folder. Choose shared hosting, VPS, or both. The script displays Git changes and asks for confirmation before committing, pushing to `origin`, and updating the selected servers.

Deployment settings live in `deploy.local.json`, which is excluded from Git. Copy `deploy.example.json` if the local file does not exist. The local shared-host entry was carried over from the previous batch file. Verify its values before use.

For the VPS, enter its SSH user, host, existing project directory, and optional key-file path and port. A website URL alone does not establish the VPS connection details. Both targets must already have a Git checkout with `origin` configured and access to the selected branch. The script updates checkouts using `git pull --ff-only`.

You can also run `push-project.bat -Target shared`, `-Target vps`, or `-Target both`. No database migrations or environment-file uploads are performed by this script.
