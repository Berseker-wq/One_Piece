One_PieceV3 — Admin dashboard

Quick install & usage

1. Place this folder in your XAMPP `htdocs` (already here).
2. Start Apache and MySQL in XAMPP.
3. Run the installer once in your browser: `http://localhost/One_PieceV3/install.php`
  - This creates database `one_piece_v3` and necessary tables and a default admin user:
    - username: `admin`
    - password: `admin123`
4. Open admin login: `http://localhost/One_PieceV3/admin/login.php` and connect.
5. From the dashboard you can upload images and names for pirates, arcs, emperors, corsairs, create crews and add crew members. You can also edit and delete entries and set optional fields like `anciennement` and `Ancien Grand Corsaire` for corsairs.

Pushing to GitHub

1. Initialize a git repo (already done by the helper script if requested) and commit your files.
2. To publish to GitHub, either:
  - Provide a remote repository URL and run `git remote add origin <url>` then `git push -u origin main`, or
  - Provide a GitHub Personal Access Token (repo scope) and the repository name and I can create it for you and push.

Security notes
- This is a minimal example. For production, secure the upload handling (validate MIME + size), use CSRF tokens, harden authentication, and protect config values.
