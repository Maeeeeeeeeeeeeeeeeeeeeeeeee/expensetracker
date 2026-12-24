EXPENSE TRACKER - XAMPP + MYSQL

SETUP
1. Extract this folder into C:\xampp\htdocs\
2. Start Apache and MySQL in XAMPP.
3. Open http://localhost/phpmyadmin/
4. Import database.sql.
5. Open http://localhost/expense_tracker_xampp_v6/

If your MySQL root account has a password, edit the PDO connection at the top of api.php.

INCLUDED
- Landing page with Sign in / Create account
- MySQL account storage and PHP sessions
- Secure password hashing with password_hash/password_verify
- Password Show/Hide controls; hidden by default
- Responsive modern navbar and mobile menu
- Available balance and starting balance
- Monthly income
- Custom categories
- Monthly budget for every category
- Budget progress bars
- Add, edit, delete and clear expenses
- Expense receipt with print
- Search and category filtering
- Spending pie chart by category
- Monthly spending report with category breakdown and transaction table
- Printable monthly report
- Modern centered modal dialogs for every confirmation/edit action
- Responsive mobile layout

IMPORTANT
Passwords are hashed, not stored as plain text. The Show/Hide control only changes visibility while typing in the browser.
The application connects to MySQL through PHP; the browser never connects directly to MySQL.


VERCEL DEPLOYMENT NOTES
- Set the Vercel Root Directory to the folder containing this README and vercel.json.
- PHP files are in /api and use the community vercel-php runtime (not an official Vercel runtime).
- Add DB_HOST, DB_NAME, DB_USER and DB_PASSWORD as Vercel Environment Variables.
- Import database.sql into a remote MySQL database; do not use 127.0.0.1 or localhost for a hosted database.
- Redeploy after committing these files and setting environment variables.
