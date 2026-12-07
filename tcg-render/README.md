# Deploy TCG Store to Render

1. Copy your existing XAMPP image files into `public/Images/`. Use a capital
   I and match the exact file names in seed.sql.
2. Create Render Postgres and connect from pgAdmin with its external connection
   details and SSL mode Require. In the new database's Query Tool, run
   schema.sql, then seed.sql once. The seed inserts ten products with their
   image paths. It uses the descriptions and stock in your uploaded seed.
3. Push this folder to GitHub. Create a Render Web Service from the repo
   using Docker and set the variables below.
4. Open the Render URL and verify the catalog, owner login, and test checkout.

`verify_stock.sql` lists active inventory. `verify_orders.sql` checks order #1;
change its order ID for later orders. `restock.sql` resets active stock to 25.

Use the internal Render Postgres connection details for the web service,
with the service and database in the same region. Use the database name
shown by Render.

| Variable | Value |
|---|---|
| PORT | 10000 |
| PGHOST | Internal database hostname |
| PGPORT | Database port, usually 5432 |
| PGDATABASE | Render database name |
| PGUSER | Render database user |
| PGPASSWORD | Render database password |
| ADMIN_PASSWORD_HASH | Hash from your local admin config, without the surrounding quotes |
| EMAILJS_SERVICE_ID | Working EmailJS service ID |
| EMAILJS_OWNER_TEMPLATE_ID | Owner template ID |
| EMAILJS_CUSTOMER_TEMPLATE_ID | Customer template ID |
| EMAILJS_PUBLIC_KEY | EmailJS public key |
| EMAILJS_PRIVATE_KEY | Current EmailJS private key |

Enter secrets in Render. Keep your existing XAMPP project for local use.
