=====================================================================
 TEA COLLECTION MANAGEMENT SYSTEM 1.0.0
 Portable Windows edition
=====================================================================

WHAT THIS IS
------------
This package contains the complete system and everything it needs:
the application, a PHP runtime and a MariaDB database engine. Nothing
else has to be installed (no XAMPP, no WAMP, no internet connection).


STARTING THE SYSTEM
-------------------
Double-click  TeaCollectionSystem.exe  (or the desktop shortcut created
by the installer). A small startup check runs for a few seconds and
then your web browser opens the sign-in page.

Default sign-in
    Username: admin
    Password: Admin@123

Change the password immediately after the first sign-in
(User menu -> Change password).


STOPPING THE SYSTEM
-------------------
Use  StopTeaCollectionSystem.exe  (Start Menu -> Tea Collection
Management System -> Stop Tea Collection System). It shuts the web
server and the database down cleanly. Closing the browser does NOT stop
them, which is normal: the system stays ready for the next sign-in.


WHERE THE DATA LIVES
--------------------
All records are stored in the  data  folder next to this file. Keep the
whole folder together when moving or backing up the system.

To back up:
  1. Stop the system.
  2. Copy the  data  folder (or the whole installation folder).
  3. Start the system again.

To move to another computer: stop the system, copy the whole folder,
and run TeaCollectionSystem.exe there.


NETWORK PORTS
-------------
The launcher uses local-only ports and moves to the next free port if
they are busy. Defaults: database 3307, web 8080. Only this computer
can reach them (bound to 127.0.0.1); nothing is exposed to the network.
The ports actually in use are written to  storage\server.pid.


TROUBLESHOOTING
---------------
* Browser did not open: open http://127.0.0.1:8080/login.php manually
  (or the http_port shown in storage\server.pid).
* "Database engine did not start": read
  storage\logs\mysql-error.log. A common cause is antivirus software
  blocking mysqld.exe; allow the program or exclude this folder.
* Windows SmartScreen may warn about an unsigned application the first
  time. Choose "More info" -> "Run anyway".
* If the folder was moved while the system was running, stop it first:
  the saved paths become invalid otherwise.
* Sign-in fails after a restore: make sure the  data  folder belongs to
  this installation and was not replaced by an empty folder.


UNINSTALLING
------------
Windows Settings -> Apps -> Tea Collection Management System ->
Uninstall. The uninstaller asks for confirmation because it deletes the
database and all records. Copy the  data  folder first if you need a
backup.

=====================================================================
 Copyright (c) 2026 Joshua Kipkoech. Academic project.
 Bundled components: PHP (PHP License 3.01), MariaDB (GPLv2).
 See docs\THIRD-PARTY-NOTICES.txt for details.
=====================================================================
