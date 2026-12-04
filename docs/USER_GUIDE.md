# PPTI Academic Platform User Guide

This guide covers each main screen in the **PPTI Academic Platform** with annotated screenshots. Match the red numbers on each image to the numbered notes below it.

## Contents

1. [Navigation Overview](#1-navigation-overview)
2. [Signing In](#2-signing-in)
3. [Student List](#3-student-list)
4. [Student Profile](#4-student-profile)
5. [Lecturer List](#5-lecturer-list)
6. [Lecturer Profile & Courses](#6-lecturer-profile--courses)
7. [Course Records List](#7-course-records-list)
8. [Course Record Details & Enrolled Students](#8-course-record-details--enrolled-students)
9. [Input Data & CSV Import](#9-input-data--csv-import)
10. [Audit Log](#10-audit-log)
11. [Account Settings](#11-account-settings)

---

## 1. Navigation Overview

All main sections live in the left sidebar. Detail pages also link to each other so you can jump straight between a lecturer profile, a course record, and a student profile.

```mermaid
flowchart LR
    Login["Login"] --> Students["Student List"]
    Students -->|"Click student row"| StudentProfile["Student Profile<br/>(Overview & Grades)"]
    Lecturers["Lecturer List"] -->|"Click lecturer row"| LecturerProfile["Lecturer Profile<br/>(Overview & Courses)"]
    LecturerProfile -->|"Click course row"| CourseRecordShow["Course Record Detail"]
    CourseRecords["Course Records List"] -->|"Click record row"| CourseRecordShow
    CourseRecordShow -->|"Click lecturer name"| LecturerProfile
    CourseRecordShow -->|"Click student row"| StudentProfile
    InputData["Input Data<br/>(Manual Forms & CSV Import)"]
    AuditLog["Audit Log"]
    Account["Account Menu<br/>(Photo, Display Name, Password)"]
```

---

## 2. Signing In

![Login Page](images/01-login.png)

1. Enter your admin username.
2. Enter your password.
3. Click **Sign In** to open the dashboard (lands on the Student List).

> **Note:** Login attempts are limited to 5 per minute. To create a new admin account on the server, run `php artisan admin:create`.

---

## 3. Student List

![Student List](images/02-students-list.png)

1. Use the left sidebar to switch between Student, Lecturer, Course Records, Input Data, and Audit Log.
2. The summary bar shows total students and counts per status (`Active`, `Graduated`, `On Leave`, `Dropout`), updating automatically as you search or filter.
3. Search by student name, NIM, email, or batch.
4. Click **Filter** to pick multiple batches, statuses, and a GPA range at once.
5. Click **Upload Photos** to bulk-upload student photos matched by NIM, with a preview step before saving.
6. Click **Download** to pick specific students or export all currently filtered results to CSV.
7. Click any student row to open their profile. Click column headers to sort.

---

## 4. Student Profile

![Student Profile](images/03-students-profile.png)

1. Click the avatar to upload, replace, or remove the student's photo (`JPG`, `PNG`, or `WEBP`, up to 5 MB).
2. Click **Edit** to update student details. Changing status to `Graduated` reveals **Graduation Date** and **Honors** (`Cum Laude`, `Magna Cum Laude`, `Summa Cum Laude`); changing status to `On Leave` or `Dropout` reveals **Status Reason**.
3. Click **Download** to export the student's overview details (or their grades when on the **Grades** tab) as CSV.
4. Switch between **Overview** (personal and academic info) and **Grades** (course grades and semester GPAs).
5. The Academic Info card shows Student ID, Batch, Cumulative GPA, Academic Status, plus Graduation Date and Honors for graduated students (or the status reason for On Leave / Dropout students).

> **Note:** Switching a student back to `Active` automatically clears any previous graduation date, honors, or status reason.

---

## 5. Lecturer List

![Lecturer List](images/04-lecturers-list.png)

1. The summary bar shows unique lecturer counts (Total, Active, Inactive) matching your current search and filters.
2. Search by name, lecturer code, NIP, email (`binus.edu` or `binus.ac.id`), or batch.
3. Click **Filter** to filter by Status, Batch, JJA, and Latest Education (multi-select).
4. Click **Upload Photos** to batch-upload lecturer photos matched by lecturer code with a preview before saving.
5. Click **Download** to select and export lecturers to CSV.
6. Lecturers assigned to multiple batches appear as one row per batch for easier sorting. Click any row to open the lecturer's profile.

---

## 6. Lecturer Profile & Courses

![Lecturer Profile Courses Tab](images/05-lecturers-profile-courses.png)

1. Switch between **Overview** (biodata, assigned batches, job start date, JJA, average IKADQ KPI, and edit modal) and **Courses** (teaching history).
2. Click **Download** to select and export the lecturer's courses to CSV.
3. Search the lecturer's courses by record code, course code, or course name.
4. Click any course row to go straight to that **Course Record** detail page.

---

## 7. Course Records List

![Course Records List](images/06-course-records-list.png)

1. Search by record code, course code or name, batch, period, or lecturer.
2. Click **Filter** to combine multiple periods, courses, batches, or lecturers.
3. Click **Download** to select and export matching course records to CSV.
4. Click any row to open the course record detail page.

---

## 8. Course Record Details & Enrolled Students

![Course Record Detail Page](images/07-course-record-show.png)

1. Click **Edit** to update the period, batch, lecturer, or IKADQ score for this record.
2. Click **Download** to export the enrolled students list (including their grades) to CSV.
3. Click the lecturer's name in the **Course Info** card to open their profile directly.
4. Use **Add Students** to enroll students into this class, or **Remove Students** to remove multiple enrollments at once.
5. Search enrolled students in this class by name or NIM.
6. The table shows each student's grade. Click any student row to open their profile.

---

## 9. Input Data & CSV Import

![Input Data](images/08-input-data.png)

1. Pick the tab for the type of record you want to add: Batch, Student, Period, Lecturer, Course, Course Record, or Grades.
2. Click **Import CSV** to open the importer for the active tab, download a CSV template, upload your file, check the validation preview, and commit.
3. Use the form below to add a single record manually. Conditional fields (such as Graduation Date / Honors or Status Reason) appear automatically based on the selected status.

### CSV Import Flow

```mermaid
flowchart LR
    A["1. Select Tab"] --> B["2. Download Template"]
    B --> C["3. Upload CSV"]
    C --> D{"Validation OK?"}
    D -->|"No"| E["Fix Rows & Re-upload"]
    E --> C
    D -->|"Yes"| F["4. Save Import"]
```

> **Note:** When importing **Course Records** via CSV, any referenced **Period** that does not exist yet is created automatically.

---

## 10. Audit Log

![Audit Log](images/09-audit-logs.png)

1. Pick a date range to narrow down the log history.
2. Filter by one or more admin accounts.
3. Filter by action type (`CREATE`, `UPDATE`, `DELETE`, `LOGIN`, `UPDATE_PHOTO`, etc.).
4. Click **Reset** to clear all active filters.
5. Click **Download** to export the filtered audit logs to CSV.
6. Each row shows the timestamp, admin, action, target entity and ID, and the old vs. new values.

---

## 11. Account Settings

![Account Settings](images/10-account-settings.png)

1. Click your name or avatar in the top-right corner to change your **Display Name**, change your **Profile Photo**, open **Change Password**, or **Sign Out**.
2. Enter your current password and a new password (at least 8 characters with uppercase, lowercase, and a number or symbol), then save.
