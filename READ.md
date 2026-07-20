# Student Loan System

CCS112 Lab Exam — Application Development and Emerging Technologies
University of Cabuyao | Faculty: Joseph D. Cartagenas

## Team Roles
| Role | Member |
|------|--------|
| Project Manager / Team Lead | [Samuel,MoroP.] |
| Database Administrator | [Maño,CornelioJr.H.] |
| Backend Developer | [Ordonia,CholoAndrewM.] |
| Frontend / UI Developer | [Morasa,DesireeO.] |
| QA & Documentation Lead | [Nuqui,JanCedricT.] |

## Requirements
- PHP 8+
- MySQL 5.7+ or MariaDB
- A web browser

## Setup Instructions
1. Import the database schema:
   mysql -u root -p < schema.sql

2. Configure database connection in api.php:
   Update $host, $user, $pass, $dbname to match your MySQL setup.

3. Start the PHP built-in server:
   php -S localhost:8000

4. Open in browser:
   http://localhost:8000

## Features
- Student CRUD (Add, Edit, Delete students)
- Loan Management (Add/Edit/Delete loans per student, with Type and Status)
- Payment Tracking (Add/Edit/Delete payments per loan)
- Automatic Total Paid and Remaining Balance calculation per loan

## Database Structure
- students — core student records
- loans — linked to students (FK: student_id), 1:M relationship
- payments — linked to loans (FK: loan_id), 1:M relationship
  ON DELETE CASCADE ensures child records are removed with parent.
