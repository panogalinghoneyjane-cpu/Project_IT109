# CSU Digital Library Repository (ITE 109 Final Project)

A library CRUD web app. Books are searched from the **Open Library** third-party API (Postman Public REST APIs collection) and saved, edited, borrowed and returned through our own PHP backend.

**Tech stack:** HTML + CSS + JavaScript (fetch) · PHP (`api.php`) · JSON file storage (`data/books.json`)

## How to run (localhost)
1. Open a terminal in this folder (the one with `index.html`).
2. Run `php -S localhost:8000`
3. Open <http://localhost:8000> (internet is required for Open Library search).

## CRUD and API map
| Operation | Request | Handled by |
|---|---|---|
| Read (search) | `GET https://openlibrary.org/search.json?q={keyword}` | Open Library (third-party) |
| Read (details) | `GET https://openlibrary.org{key}.json` | Open Library (third-party) |
| Read (library) | `GET api.php` / `GET api.php?id={id}` | api.php |
| Create | `POST api.php` (librarian) | api.php |
| Update | `PUT api.php?id={id}` (librarian) | api.php |
| Borrow / Return | `PATCH api.php?id={id}` | api.php |
| Delete | `DELETE api.php?id={id}` (librarian) | api.php |

The role (librarian / student / faculty) is sent in the `X-Role` header. Open Library is read-only, so data from it is saved into the library through `api.php`.

## Postman
Import `CSU_Library_Postman_Collection.json` (variable `baseUrl` = `http://localhost:8000`).

## Files
`index.html` (app) · `api.php` (backend) · `csu-logo.png` (header logo, keep beside index.html) · `data/` (saved books) · `CSU_Library_Postman_Collection.json`
