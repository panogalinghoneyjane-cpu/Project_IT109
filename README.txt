CSU DIGITAL LIBRARY  (ITE 109 Final Project)
=============================================
HOW TO RUN (Windows, using Herd's PHP 8.4):
1. Open PowerShell inside this folder (library-app).
2. Run:
   & "C:\Users\USER\.config\herd\bin\php84\php.exe" -S localhost:8000
3. Open  http://localhost:8000  in the browser.

No database or composer install needed. Books are saved in data/books.json.

THIRD-PARTY API: Open Library  https://openlibrary.org/search.json?q=harry+potter
CRUD:
  Create -> POST   api.php          (librarian adds a book found in Open Library)
  Read   -> GET    api.php          + GET openlibrary.org/search.json
  Update -> PUT    api.php?id=...   (librarian edits title/category/copies)
  Delete -> DELETE api.php?id=...   (librarian)
  Borrow/Return -> PATCH api.php?id=...  body {"action":"borrow"|"return"}
Roles: librarian = full CRUD | student/faculty = read, search, borrow/return.

LOGO: csu-logo.png (emblem only) must stay beside index.html (shown in the header).

POSTMAN: import CSU_Library_Postman_Collection.json
