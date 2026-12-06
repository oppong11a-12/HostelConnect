# HostelConnect
### Connecting Students to Their Ideal Accommodation

**A Multi-University Web-Based Student Hostel Booking System in Ghana**

HostelConnect is a web-based accommodation management and booking platform designed to connect tertiary students with private hostel owners around universities in Ghana.

The system provides a centralised platform where students can discover hostels, explore available rooms, make bookings and manage payments. Hostel owners can manage their hostels and rooms, while administrators oversee system activities.

---

## 1. Project Overview

Finding suitable hostel accommodation is a major challenge for many tertiary students in Ghana. Students often struggle to identify available rooms, compare accommodation prices and secure reliable accommodation before the academic semester begins.

HostelConnect addresses these challenges by providing an online platform that simplifies hostel discovery, room management, booking and payment processes.

The initial implementation focuses on:

- Akenten Appiah-Menka University of Skills Training and Entrepreneurial Development (AAMUSTED)
- Kwame Nkrumah University of Science and Technology (KNUST)
- Kumasi Technical University (KTU)

The system is designed to accommodate additional universities through its database structure.

---

## 2. Project Objectives

The main objectives are to:

1. Develop a secure user registration and authentication system.
2. Enable students to discover and explore private hostels.
3. Allow students to view hostel and room information.
4. Provide room booking and reservation functionality.
5. Integrate Paystack Sandbox for payment processing.
6. Enable hostel owners to manage hostels, rooms and bookings.
7. Provide administrators with system management capabilities.

---

## 3. Core System Features

### Student Module
- Student registration and login.
- Browse available hostels.
- View hostel details.
- Explore available rooms.
- Book accommodation.
- View booking information.
- Access payment history.

### Hostel Owner Module
- Owner authentication.
- Add and manage hostels.
- Manage hostel rooms.
- View student bookings.
- Monitor payment information.

### Administrator Module
- Administrative dashboard.
- User management.
- Hostel management.
- System overview and monitoring.

### Payment Module
- Paystack Sandbox integration.
- Payment processing workflow.
- Booking payment records.
- Payment history management.

---

## 4. User Roles

| User Role | Responsibilities |
|---|---|
| Student | Discover hostels, book rooms and manage payments. |
| Hostel Owner | Manage hostels, rooms and student bookings. |
| Administrator | Manage users, hostels and system activities. |

---

## 5. Technology Stack

| Component | Technology |
|---|---|
| Frontend | HTML5, CSS3, JavaScript |
| Backend | PHP |
| Database | MySQL / MariaDB |
| Local Server | XAMPP |
| Payment Integration | Paystack Sandbox |
| Version Control | Git |
| Repository Hosting | GitHub |
| Development Environment | Visual Studio Code |
| Testing | PHP automated tests |

---

## 6. System Architecture

HostelConnect follows a web-based client-server architecture.

**Presentation Layer**
- HTML
- CSS
- JavaScript

**Application Layer**
- PHP
- Authentication and authorization
- Hostel management
- Room booking
- Payment processing

**Database Layer**
- MySQL / MariaDB
- Relational database management

**External Service**
- Paystack Sandbox

---

## 7. Database Structure

The system uses a relational database named:

`hostelconnect_db`

The principal database tables include:

| Table | Description |
|---|---|
| universities | Stores supported university information. |
| users | Stores student, owner and administrator accounts. |
| hostels | Stores hostel information. |
| rooms | Stores hostel room information. |
| bookings | Stores student accommodation bookings. |
| payments | Stores payment transaction records. |

---

## 8. Security Features

The application incorporates security measures including:

- Password hashing.
- Session-based authentication.
- Role-based access control.
- CSRF token validation.
- Input validation.
- Protected application routes.
- Database interaction through PHP database connectivity.

---

## 9. System Requirements

To run HostelConnect locally, you need:

- Windows, Linux or macOS.
- XAMPP.
- PHP 8.x.
- MySQL or MariaDB.
- Visual Studio Code or another code editor.
- A modern web browser.
- Internet connectivity for external payment service testing.

---

## 10. Installation and Setup

### Step 1: Clone the Repository

Open your terminal and run:

```bash
git clone https://github.com/oppong11a-12/HostelConnect.git
```

### Step 2: Move the Project

Copy the project folder into your XAMPP `htdocs` directory.

Example:

```text
C:\xampp\htdocs\HostelConnect
```

If your XAMPP installation uses another directory, use its corresponding `htdocs` folder.

### Step 3: Start XAMPP

Start:

- Apache
- MySQL

### Step 4: Create the Database

Create a MySQL database named:

```sql
CREATE DATABASE hostelconnect_db;
```

### Step 5: Import the Database

Import the project's database SQL file using phpMyAdmin or the MySQL command-line client.

Ensure that all required tables are created successfully.

### Step 6: Configure Database Connection

Open:

```text
config/database.php
```

Configure the database connection details according to your local MySQL installation.

Do not commit production credentials or secret API keys to GitHub.

### Step 7: Configure Paystack Sandbox

Configure the required Paystack Sandbox credentials using the application's payment configuration.

Use test credentials only.

### Step 8: Run the Application

Open your browser and visit:

```text
http://localhost/HostelConnect/
```

---

## 11. Project Structure

The project is organised into application modules and supporting resources.

```text
HostelConnect/
│
├── admin/
├── student/
├── owner/
├── config/
│   ├── auth_check.php
│   ├── database.php
│   └── role_check.php
│
├── public/
│   └── images/
│
├── documentation/
│   ├── diagrams/
│   ├── testing/
│   ├── sprint-plans/
│   ├── risk-register/
│   └── reflections/
│
├── tests/
│
├── includes/
├── index.php
├── README.md
└── ...
```

*Note: The structure above is illustrative. Refer to the actual repository for the complete directory structure.*

---

## 12. Testing

Testing was conducted to evaluate the functionality and reliability of the application.

Testing activities include:

- User authentication testing.
- Hostel management testing.
- Room management testing.
- Booking functionality testing.
- Payment workflow testing.
- Input validation testing.
- Automated application tests.

Automated test files are maintained in the project's testing directory.

---

## 13. Development Methodology

The project adopted the Agile Software Development Methodology.

Development activities were organised into iterative stages, with team members taking rotating responsibilities.

The project was developed over eight weeks.

### Team Responsibilities

| Member | Assigned Responsibility |
|---|---|
| Francis Oppong | Project Manager |
| Joseph | Lead Developer |
| Clifford | Documentation Lead |
| Prince | Software Tester |

Team members collaborated through GitHub using branches, commits and pull requests.

---

## 14. Project Documentation

Supporting documentation is maintained in the `documentation/` directory.

Documentation includes:

- Software Requirements Specification (SRS).
- System Design Document.
- Entity Relationship Diagram (ERD).
- Use Case Diagram.
- Context Diagram.
- Data Flow Diagrams.
- Sequence Diagram.
- Activity Diagram.
- Database documentation.
- Sprint Plans.
- Risk Register.
- Test Plan and Test Results.
- Individual Reflections.

---

## 15. Project Limitations

The current implementation is an academic prototype.

Some aspects may require further development before large-scale commercial deployment, including:

- Production payment configuration.
- Deployment and hosting optimisation.
- Expanded university coverage.
- Additional notification services.
- Advanced reporting and analytics.

---

## 16. Future Enhancements

Potential future improvements include:

- SMS and email notifications.
- Advanced hostel search and filtering.
- Google Maps integration.
- Student reviews and ratings.
- Mobile application support.
- Advanced payment reporting.
- Expanded university coverage.

---

## 17. Project Repository

GitHub Repository:

https://github.com/oppong11a-12/HostelConnect

---

## 18. Academic Project Information

**Project Title:** Design and Implementation of a Multi-University Web-Based Student Hostel Booking System in Ghana.

**Project Name:** HostelConnect

**Project Duration:** Eight Weeks.

**Team Size:** Four Members.

**Development Methodology:** Agile Software Development.

**Institution:** Akenten Appiah-Menka University of Skills Training and Entrepreneurial Development (AAMUSTED).

---

## 19. Acknowledgement

We acknowledge our lecturer for the guidance, supervision and opportunity to apply software engineering, systems analysis, database management, web development and software testing principles in developing HostelConnect.

We also appreciate the contributions and collaboration of every team member throughout the project.

---

**HostelConnect — Connecting Students to Their Ideal Accommodation.**


# 20. System Diagrams

The following diagrams illustrate the analysis, structure, and workflows of HostelConnect.

## 20.1 Use Case Diagram

![HostelConnect Use Case Diagram](documentation/diagrams/Use_Case_Diagram.png)

---

## 20.2 Context Diagram

![HostelConnect Context Diagram](documentation/diagrams/DFD_Context_Diagram.png)

---

## 20.3 Data Flow Diagram – Level 0

![HostelConnect DFD Level 0](documentation/diagrams/DFD_Level_0.png)

---

## 20.4 Data Flow Diagram – Level 1: Booking

![HostelConnect DFD Level 1 Booking](documentation/diagrams/DFD_Level_1_Booking.png)

---

## 20.5 Sequence Diagram

![HostelConnect Sequence Diagram](documentation/diagrams/Sequence_Diagram_Booking.png)

---

## 20.6 Activity Diagram

![HostelConnect Activity Diagram](documentation/diagrams/Activity_Diagram_Booking.png)

---