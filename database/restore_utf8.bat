@echo off
chcp 65001 >nul
"C:\xampp\mysql\bin\mysql.exe" -uroot --default-character-set=utf8mb4 < "C:\Users\pituk\Downloads\citas\database\schema.sql"
"C:\xampp\mysql\bin\mysql.exe" -uroot --default-character-set=utf8mb4 < "C:\Users\pituk\Downloads\citas\database\seeds\demo_data.sql"
