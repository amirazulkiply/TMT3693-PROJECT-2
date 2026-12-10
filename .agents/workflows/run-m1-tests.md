# run-m1-tests

1. Make sure MySQL is running and `.env` has the right database settings.
2. In a terminal start the site with `php -S localhost:8000 -t public public/index.php`.
3. In a second terminal run `php tests/run_m1_tests.php http://localhost:8000`.
4. Show me the result table. For every FAIL, explain the cause in plain language and point to the file and line, but do not change code until I approve.
