# Library Management System

A small web application for a library, written in **PHP 8 from scratch (no framework)**
with an **SQLite** database. It is the running project of the course
*Software Engineering / Web and Multimedia Engineering* (CSCI 2313 – WDMM 3314),
Islamic University of Gaza.

**Student:** Al-Baraa Abdelhadi Ahmed Awwad – 120221169  
**Teacher:** Dr. Abdelkareem Alashqar

## Implemented use cases

The analysis and design of the system (8 use cases) are in the project document.
Two use cases are implemented and tested:

| Use case | Description |
|----------|-------------|
| UC-01 Login | A librarian logs in with a username and password; a member logs in with a Member ID. |
| UC-07 Borrow Book | A book is lent to a member for 14 days; a member may hold at most 3 books; a borrowed book cannot be lent again. |

## Requirements

* PHP 8.1 or newer with the `pdo_sqlite` extension (it is enabled in most PHP installations).
* The `curl` extension is needed only for the acceptance tests.
* Nothing else: no Composer, no packages, no database server.

## Run the system

```bash
php -S localhost:8000 -t public
```

Open <http://localhost:8000> in a browser.

* Librarian: username `admin`, password `admin123`
* Member: Member ID `1` (Sara Ali) or `2` (Omar Khaled)

The database file `data/lms.db`, the librarian account and some sample books and members
are created automatically on the first run. Delete `data/lms.db` to start again.

## Run the tests

```bash
php tests/unit_tests.php          # 10 unit tests
php tests/system_tests.php        # 11 system test cases
php tests/acceptance_tests.php    # 6 acceptance scenarios (starts the server itself)
```

Each program prints the results and writes a JSON file in the `tests` folder.

## Project structure

The folders are the packages of the package diagram (Chapter 3 of the document).

```
public/
  index.php            the only page the web server runs (entry point)
  assets/style.css
src/
  bootstrap.php        autoloader (written from scratch)
  Router.php           front controller: path -> screen
  Response.php  App.php  helpers.php
  UI/                  MainMenu, BorrowScreen, View + templates/ (HTML)
  AppLogin/            LoginForm (screen) and AuthManager (UC-01)
  Control/             BookManager, MemberManager, LoanManager, BusinessError
  Entities/            Librarian, Book, Member, Loan
  Encryption/          PasswordEncryptor (PBKDF2 + salt)
  Database/            DatabaseManager (Singleton, PDO + SQLite)
tests/                 unit, system and acceptance tests (own tiny test runner)
data/                  SQLite database (created at run time, not in Git)
```

## Design notes

* **No framework:** the autoloader, router, templates, password hashing and test runner are
  written from scratch. Only built-in PHP features (PDO/SQLite, sessions, `hash_pbkdf2`) are used.
* **Layers:** UI/AppLogin (boundary) -> Control (business rules) -> Entities / Database.
* **SQL safety:** every query uses prepared statements (`?` parameters).
* **Passwords** are never stored as text; they are PBKDF2 hashes with a random salt.
* **Borrowing** saves the loan and the book status in one database transaction.
