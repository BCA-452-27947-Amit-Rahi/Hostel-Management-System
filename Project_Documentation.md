

“HOSTEL MANAGEMENT SYSTEM”
A

Project Report

Submitted in partial fulfillment of the requirement for the award of Degree of
Bachelor of Computer Applications

Submitted to

452 – CIMAGE COLLEGE, PATNA









Submitted ByUnder Joint Guidance ofAMIT RAHI
Registration No.202345200011
BCA-3rd Year
Session-2023-2026Prof. Raju Upadhyay &
Prof. Sanjeev Kumar
[Asst. Professor]
Computer Science & Applications
 Cimage College, Patna

Department of Computer Science & Applications
                            Session 2023-2026




Date: 	

APPROVAL CERTIFICATE

The project report entitled “HOSTEL MANAGEMENT SYSTEM”, being submitted by AMIT RAHI (202345200011) has been examined by us and is hereby approved for the award of degree “Bachelor of Computer Applications”, for which it has been submitted. It is understood that by this approval the undersigned do not necessarily endorse or approve any statement made, the opinion expressed or conclusion drawn therein, but approve the project only for the purpose for which it has been submitted.






















(Internal Examiner)	(External Examiner)


Date:	Date:

 Cimage College, Patna

Department of Computer Science & Applications
                            Session 2023-2026


Date: 	


DECLARATION



I, AMIT RAHI  hereby declare that the work, which is being presented in the project report entitled “HOSTEL MANAGEMENT SYSTEM”, partial fulfillment of the requirements for the award of degree of “Bachelor of Computer Applications” submitted in the department of Computer Science & Applications (Cimage College) is an authentic record of my                own work carried under the joint guidance of Prof. Raju Upadhyay Sir and Prof. Sanjeev Kumar Sir. I have not submitted the matter embodied in this report for the award of any other degree.
                                                           AMIT RAHI
                                                                                                                          Registration No : 202345200011
                                                                                            BCA 3rd Year
                                                                                                                            Session-2023-2026


ACKNOWLEDGEMENT

“A journey is easier when you travel together. Interdependence is certainly more valuable than
independence.”

       I would like to thanks, Prof. Raju Upadhyay Sir and Prof. Sanjeev Kumar Sir, for providing regular guidance and insight into my project work. I also thank them for all advice he has given me in the past year, and for always having time for me, whenever I needed.

       I give special thanks to Dr. Amit Kumar Shukla Sir, Prof. Ravi Kumar Soni Sir, and Prof. Anjesh Kumar Sir for always being willing to help find solutions to any problems I had with my work.

       “The completion of any project depends upon the cooperation, coordination, and combined efforts of several resources of knowledge, inspiration, and energy”.

       I also extend my deepest gratitude to Director, CIMAGE GROUP OF INSTITUITIONS, PATNA, Dr. Neeraj Agrawal Sir, Dean CIMAGE GROUP OF INSTITUITIONS, PATNA, Dr. Neeraj Kumar Sir and Centre Head Mrs. Megha Agrawal Ma’am for providing all the necessary facilities and true encouraging environment to bring out the best in my endeavors.

       I express my gratitude and thanks to all the staff members of Computer Science departments for their sincere cooperation in furnishing relevant information to complete this Project well in time successfully.

       I extend a special word to my friends, who have been a constant source of inspiration throughout my project work.

       Lastly but not least I must express my cordial thank to my parent and family members who gave me the moral support without that it is impossible to complete my project work. With this note, I thank everyone for the support.



AMIT RAHI

Registration No : 202345200011

 BCA 3rd Year
 Session-2023-2026



Smart Hostel Management System

CONTENTS
• INTRODUCTION
• OBJECTIVE
• PROJECT CATEGORY PHP
• ADVANTAGES OF PHP
• TOOLS/PLATFORM REQUIRED
• HARDWARE & SOFTWARE REQUIREMENTS
• PROBLEM DEFINITION
• REQUIREMENT SPECIFICATIONS
• PROJECT PLANNING & SCHEDULING
• GANTT CHART
• PERT CHART
• SYSTEM ANALYSIS
• IDENTIFICATION OF NEED
• FEASIBILITY STUDY
• ANALYSIS
• DFD (DATA FLOW DIAGRAM)
• MODULE DESCRIPTION
• DATA STRUCTURE SNAPSHOT
• LIST OF REPORTS
• SCOPE AND FUTURE ENHANCEMENT
• IMPLEMENTATION METHODOLOGY
• TESTING
• LIMITATIONS AND FURTHER ENHANCEMENTS
• SECURITY MECHANISM
• SNAPSHOTS
• APPENDIX: ALL SOURCE CODE

INTRODUCTION
The Smart Hostel Management System is a comprehensive web-based application 
specifically developed to handle and automate the extensive daily activities involved 
in managing a hostel facility. In traditional settings, hostel management relies heavily 
on manual paperwork, physical ledgers, and disjointed communication channels, which 
inevitably leads to inefficiencies, data loss, and an increased margin for human error.
This project introduces a centralized digital platform where administrators and students 
can interact seamlessly.
 By bridging the communication gap, the system ensures that room allocation, fee 
collection, complaint resolution, and notice distribution are handled in real-time. The 
application provides a user-friendly interface powered by modern web technologies 
such as HTML5, CSS3, Bootstrap 5, and JavaScript on the frontend, while leveraging 
the robust capabilities of PHP 8.x and MySQL on the backend.
Ultimately, the introduction of this software solution translates to a drastically 
reduced administrative workload, transparent financial tracking, improved student 
satisfaction through prompt grievance redressal, and an overall optimization of hostel 
resources. It serves as a prime example of how digital transformation can modernize 
traditional institutional management.







OBJECTIVE
The primary and secondary objectives of the Smart Hostel Management System are multifaceted, designed to address the distinct needs of both the administrative staff and the student residents:
• Process Automation: To completely eliminate manual data entry processes by digitalizing student registrations, room allocations, and fee management.
• Centralized Database Management: To maintain a secure, robust, and easily queryable database (MySQL) that stores student profiles, financial transactions, and room occupancy status securely.
• Efficient Room Allocation: To provide administrators with a clear, real-time overview of vacant and occupied rooms, allowing for swift and conflict-free room assignments.
• Transparent Fee Tracking: To maintain an accurate digital ledger of all student fee payments, generating instant reports on defaulters and overall revenue collection.
• Streamlined Grievance Redressal: To empower students to easily log complaints regarding maintenance or facilities, and allow admins to track and update the resolution status seamlessly.
• Effective Communication: To feature a digital notice board where administrators can broadcast important announcements instantly to all registered students.
• Data Security & Integrity: To implement stringent security measures, including role-based access control, password hashing, and SQL injection prevention, ensuring that sensitive institutional data remains protected at all times.
PROJECT CATEGORY PHP
This project is categorized as a Web Application Development project leveraging the PHP (Hypertext Preprocessor) ecosystem. While some initial requirements may have suggested Java as the primary language, the architecture of this specific solution has been carefully crafted using PHP due to its exceptional suitability for web-based, database-driven applications.
The system operates on a Client-Server architecture. The client side consists of web browsers accessing the application, providing the user interface rendered via HTML, styled with Bootstrap 5, and made interactive with Vanilla JavaScript. The server side is powered by an Apache web server executing PHP scripts. These scripts act as the middleware, processing user requests, executing business logic, and interacting with the MySQL relational database to fetch or mutate data.
This technological stack (commonly known as the XAMPP or LAMP stack) represents one of the most reliable, widely deployed, and cost-effective paradigms in the software industry for building scalable management systems.
ADVANTAGES OF PHP
The selection of PHP for developing the Smart Hostel Management System offers numerous strategic and technical advantages:
• Open Source and Cost-Effective: PHP is entirely open-source and free to use. This eliminates licensing costs for the core technology, making the project highly economical to develop and deploy.
• Platform Independence: PHP scripts can run across various operating systems including Windows, Linux, and macOS. This ensures that the application is not vendor-locked to a specific server environment.
• Seamless Database Integration: PHP natively supports secure and efficient connections to MySQL databases via the PDO (PHP Data Objects) extension. This makes data retrieval, insertion, and manipulation incredibly fast and reliable.
• Rapid Development Lifecycle: The language syntax is highly intuitive, allowing developers to build complex functionalities (like session management, form handling, and file uploads) with minimal code.
• High Performance: PHP 8.x introduces the JIT (Just-In-Time) compiler, significantly improving execution speed and allowing the application to handle multiple concurrent users (e.g., hundreds of students logging in simultaneously) without lag.
• Massive Community Support: Being one of the most popular web languages, PHP benefits from a massive global community. This provides access to extensive documentation, libraries, and best practices that ensure the system remains modern and secure.
TOOLS/PLATFORM REQUIRED
The successful development, execution, and deployment of this project necessitate the following tools and platforms:
• Backend Language: PHP 8.x - Used for server-side logic, session management, and database communication.
• Database Management System: MySQL - Used for creating relational tables to store all persistent data like user credentials, rooms, and fees.
• Frontend Technologies: HTML5 (for structure), CSS3 (for custom styling), Bootstrap 5 (for responsive, mobile-first design components), and JavaScript (for client-side validation and interactivity).
• Local Server Environment: XAMPP (cross-platform, Apache, MySQL, PHP, Perl) - Provides the necessary local server stack to test and run the application during development.
• Integrated Development Environment (IDE): Visual Studio Code (VS Code) - The primary text editor used for writing, formatting, and debugging the source code.
• Web Browser: Google Chrome, Mozilla Firefox, or Microsoft Edge for rendering the application and testing cross-browser compatibility.
• Version Control: Git (optional but recommended) for tracking changes in the source code.
HARDWARE & SOFTWARE REQUIREMENTS
Hardware Requirements (For Server / Admin PC):
• Processor: Intel Core i3 (or AMD equivalent) 2.0 GHz or higher.
• RAM: Minimum 4 GB (8 GB recommended for optimal server performance).
• Storage: Minimum 50 GB of free Hard Disk Drive (HDD) or Solid State Drive (SSD) space for storing the application, database, and uploaded files.
• Network: A stable Local Area Network (LAN) or Internet connection for client-server communication.
Software Requirements:
• Operating System: Windows 10/11, Ubuntu Linux, or macOS.
• Web Server Software: Apache HTTP Server (typically bundled with XAMPP).
• Database Software: MySQL Server.
• Client Software: Any modern web browser with JavaScript enabled.
PROBLEM DEFINITION
In the absence of an automated system, the hostel administration faces numerous operational bottlenecks. The existing manual system is heavily reliant on paper-based records, physical files, and verbal communication, which presents the following distinct problems:
• Data Redundancy and Inconsistency: Maintaining multiple physical ledgers often leads to duplicate entries. For example, a student's fee record might be updated in one ledger but missed in another, leading to administrative confusion.
• Time-Consuming Room Allocation: Finding a vacant room matching a student's requirements requires manually flipping through heavily populated registers, a process that is slow and highly prone to human error.
• Inefficient Fee Tracking: Manually calculating total fees collected, pending dues, and identifying defaulters takes days of administrative effort, severely impacting the financial tracking of the institution.
• Poor Grievance Management: Students often have to write complaints on paper or tell a warden verbally. These complaints are easily misplaced, forgotten, or ignored, leading to a high level of dissatisfaction among residents.
• Lack of Transparency: Students have no self-service mechanism to check their fee payment history or room status, forcing them to constantly visit the administrative office for minor queries.
• Data Vulnerability: Physical records are highly susceptible to damage from fire, water, or misplacement, threatening the integrity of years of institutional data.
REQUIREMENT SPECIFICATIONS
The system is designed to fulfill a comprehensive set of Functional and Non-Functional requirements:
Functional Requirements:
• Authentication Module: Secure login and registration systems for both Administrators and Students. The admin must manually approve student registrations to prevent unauthorized access.
• Admin Dashboard: A centralized hub displaying key metrics: total students, total rooms, total collected fees, and pending complaints.
• Room Management: The admin shall be able to add new rooms, define their capacity, allocate students to specific rooms, and deallocate them when they leave.
• Fee Management: The admin shall be able to log fee payments, generate receipts, and view a master list of all financial transactions.
• Complaint Tracking: Students shall be able to submit detailed complaints. Admins can view these, take action, and update the status to "Resolved".
• Notice Board: A digital announcement system where admins can publish notices visible to all students on their respective dashboards.
Non-Functional Requirements:
• Security: All user passwords must be securely hashed. The system must be protected against common web vulnerabilities (SQLi, XSS).
• Usability: The UI must be highly intuitive, requiring zero technical training for the end-users. It must be fully responsive (mobile-friendly).
• Performance: Page load times must be minimal, and database queries must be optimized using proper indexing and prepared statements.
• Reliability: The system must maintain 99.9% uptime when deployed on a stable server environment.
PROJECT PLANNING & SCHEDULING
The development of the Smart Hostel Management System strictly adhered to the Software Development Life Cycle (SDLC). Proper planning and scheduling were critical to delivering a robust application within the stipulated timeframe. The project was broken down into the following phases:
• Phase 1: Requirement Elicitation (Days 1-3): Gathering the exact needs of hostel administrators, understanding the manual workflow, and documenting the functional specifications.
• Phase 2: System and Database Design (Days 4-7): Creating ER Diagrams, defining the relational database schema, planning the UI/UX, and selecting the technology stack.
• Phase 3: Backend Development (Days 8-15): Setting up the PHP architecture, writing the authentication logic, establishing database connections, and creating the CRUD (Create, Read, Update, Delete) APIs for various modules.
• Phase 4: Frontend Development (Days 16-22): Designing the Admin and Student dashboards using HTML, CSS, and Bootstrap. Integrating the frontend with the PHP backend to display dynamic data.
• Phase 5: Testing and Debugging (Days 23-27): Conducting rigorous unit tests, checking for security vulnerabilities, validating forms, and fixing bugs discovered during integration testing.
• Phase 6: Deployment and Documentation (Days 28-30): Deploying the system on the local XAMPP server, writing the setup scripts (setup.php), and generating this comprehensive project documentation.
GANTT CHART
A Gantt chart is a visual view of tasks scheduled over time. It is used for planning projects of all sizes and is a useful way of showing what work is scheduled to be done on specific days. Below is the designated space to insert the project timeline Gantt chart.
[INSERT GANTT CHART IMAGE HERE]
(Ensure the chart displays the 6 phases mentioned in the scheduling section over a 30-day timeline) 
PERT CHART
A PERT (Program Evaluation Review Technique) chart is a project management tool used to schedule, organize, and coordinate tasks within a project. It illustrates the dependencies between different modules of the hostel management system. Below is the designated space to insert the PERT chart.
[INSERT PERT CHART IMAGE HERE]
(Ensure the chart highlights the critical path from Database Design -> Backend API -> Frontend Integration) 
SYSTEM ANALYSIS
System analysis involves studying the existing manual procedures and designing an automated information system to improve efficiency. During the analysis phase of this project, we compared the limitations of the current system with the proposed benefits of the new software.
Existing System Analysis: The current system requires students to stand in long queues for fee payments and room allocations. Wardens maintain thick ledger books that are difficult to search. Retrieving the payment history of a specific student from three months ago can take up to an hour of manual searching.
Proposed System Analysis: The proposed system digitizes this entire workflow. Searching for a student's history takes milliseconds using an SQL query. Data is structured relationally, meaning a student's profile is automatically linked to their room allocation and their fee payments. This interconnected data model drastically reduces administrative overhead and provides instant, actionable intelligence through the dashboard analytics.
IDENTIFICATION OF NEED
The imperative need for this specific software solution stems from the rapid expansion of educational institutions and the corresponding increase in hostel capacities. As the number of residents scales from dozens to hundreds, manual management becomes mathematically and logistically impossible to maintain without high error rates.
Furthermore, in the digital age, students expect immediate access to information. They require a transparent mechanism to view their dues and submit complaints without navigating a complex bureaucratic process. The administration needs this system to prevent revenue leakage (untracked pending fees) and to ensure optimal utilization of hostel real estate (ensuring no room remains accidentally vacant due to poor record-keeping). Thus, the need is driven by both financial accountability and operational efficiency.
FEASIBILITY STUDY
Before writing the code, a comprehensive feasibility study was conducted to determine whether the project was viable from technical, economic, and operational standpoints.
TECHNICAL FEASIBILITY:
The project is highly technically feasible. It does not require experimental or cutting-edge AI technologies; instead, it relies on the proven, stable LAMP/XAMPP stack. PHP and MySQL are perfectly suited for building data-heavy administrative portals. The hardware required to host the server is minimal—an average modern computer can handle thousands of database queries per second, which is more than sufficient for a hostel environment.
ECONOMICAL FEASIBILITY:
The economic feasibility of this project is exceptional. By utilizing 100% open-source technologies (PHP, MySQL, Apache, Bootstrap), there are absolutely zero software licensing costs. The only economic requirements are the existing administrative computer hardware and the developer's time. The Return on Investment (ROI) is extremely high, as the system will save hundreds of man-hours per month and prevent financial losses due to untracked fee defaulters.
OPERATIONAL FEASIBILITY:
Operational feasibility assesses how well the proposed system solves the problems and takes advantage of the opportunities identified during scope definition. The system features a modern, clean, and intuitive UI based on Bootstrap 5. It uses recognizable icons, clear navigation sidebars, and straightforward forms. Therefore, the learning curve for hostel wardens and students is virtually non-existent. Operational feasibility is guaranteed because the system mimics the real-world workflow but removes the friction of paper.
ANALYSIS
The core analysis of the application revolves around data flow and entity relationships. The system centers on three primary entities: the Admin, the Student, and the Room. The Admin has overarching control, mutating the state of Rooms and verifying the financial status of Students. Students are consumers of the data (viewing notices, checking their allocated rooms) and creators of specific data streams (submitting complaints, updating personal profiles).
The architecture ensures strict isolation of concerns. Students cannot access administrative routing, secured by PHP session verification at the top of every script. The database acts as the single source of truth, ensuring that if a room's capacity is reached, the application logic will strictly prevent the admin from allocating further students to it, thereby enforcing physical constraints through software logic.
DFD (DATA FLOW DIAGRAM)
A Data Flow Diagram maps out the flow of information for any process or system. It uses defined symbols like rectangles, circles, and arrows to show data inputs, outputs, storage points, and the routes between each destination.
• Level 0 DFD (Context Diagram): Shows the entire Hostel Management System as a single process interacting with external entities (Admin and Student).
• Level 1 DFD: Breaks down the main process into sub-processes like Authentication, Room Management, Fee Processing, and Grievance Handling.
[INSERT DATA FLOW DIAGRAM (DFD) IMAGE HERE]
(Include both Level 0 and Level 1 DFDs demonstrating the interaction between Admin, Student, and Database) 
MODULE DESCRIPTION
The application is modularized to ensure clean code and easy maintenance. The primary modules are:
• 1. Authentication & Authorization Module: Handles user registration, secure login, password hashing, and session creation. It explicitly differentiates between Admin sessions and Student sessions, redirecting unauthorized access attempts back to the login screen.
• 2. Dashboard & Analytics Module: Generates real-time statistics. For the admin, it aggregates data to show total active students, available rooms, and unresolved complaints. For the student, it shows personal profile summaries and recent notices.
• 3. Room Management Module: A core administrative feature allowing the creation of room entries (e.g., Room 101, Capacity: 3). It includes the allocation engine, which ties a student ID to a room ID, and automatically updates the room's occupancy status.
• 4. Fee Management Module: Allows admins to record payments against specific students. It logs the amount, date, and transaction remarks, effectively building a financial ledger that can be queried to find pending dues.
• 5. Complaint / Grievance Module: A two-way communication channel. Students submit complaints (e.g., "Fan not working in Room 101"). Admins view a list of these complaints, assign maintenance, and update the status from "Pending" to "Resolved".
• 6. Notice Board Module: A broadcasting tool. Admins write announcements which are instantly visible on the student dashboard, replacing physical notice boards.
DATA STRUCTURE SNAPSHOT
The backbone of the application is a highly normalized MySQL relational database designed to prevent data duplication and ensure data integrity. The schema utilizes foreign keys to link related data.
Key Tables Include:
• admins: Stores administrative credentials.
• students: Stores personal details, contact info, and encrypted passwords. Includes an "is_approved" flag.
• rooms: Stores room numbers, total capacity, and current occupancy count.
• room_allocations: A mapping table linking student_id to room_id with allocation dates.
• fees and payments: Tracks financial transactions linked to specific students.
• complaints: Logs issues, linking the student_id to the complaint text and its resolution status.
[INSERT DATABASE ER DIAGRAM / SCHEMA SNAPSHOT IMAGE HERE]
(Ensure the relationships like One-to-Many between Students and Complaints are visible) 
LIST OF REPORTS
Reporting is a critical feature for institutional administration. The system is capable of generating various dynamic views and reports:
• Registered Students Report: A master list of all approved and pending students, including their contact information and emergency details.
• Room Occupancy Report: A detailed view showing which rooms are full, partially filled, or completely vacant, assisting in new admissions.
• Financial / Fee Report: A chronological log of all payments received, which can be used for accounting and auditing purposes.
• Defaulters List: A dynamically generated view (based on fee data) highlighting students who have not cleared their dues.
• Maintenance Action Report: A list of all resolved and pending complaints, useful for evaluating the efficiency of the hostel maintenance staff.
SCOPE AND FUTURE ENHANCEMENT
Current Scope: The current system successfully covers the fundamental requirements of hostel administration, including digital onboarding of students, room assignment, manual fee tracking, and basic communication (complaints and notices). It is designed to function perfectly on a local intranet or a dedicated web server.
Future Enhancements: The architecture is scalable, allowing for significant future upgrades:
• Online Payment Gateway: Integrating APIs like Stripe, PayPal, or Razorpay to allow students to pay fees directly through the portal via Credit Card or UPI.
• Automated Email/SMS Alerts: Integrating SMTP or SMS gateways (like Twilio) to automatically notify students about pending fees or room allocations.
• Biometric/RFID Attendance: Linking the system database to physical hardware at the hostel gates to automatically track student entry and exit times.
• Mess / Canteen Module: Adding features to track student meal plans, generate daily food consumption reports, and manage inventory for the hostel kitchen.
IMPLEMENTATION METHODOLOGY
The project was developed using an iterative, Agile-inspired methodology. Instead of attempting to build the entire system at once, the development was broken down into functional sprints.
First, the database schema was finalized and created via the setup.php script. Then, the core Authentication module was implemented to secure the application. Following this, individual modules (Rooms, Fees, Complaints) were developed sequentially. After a module was built, it was immediately integrated into the UI and tested. This iterative process ensured that any architectural flaws were caught early, and allowed for continuous refinement of the user interface based on practical testing.
TESTING
Robust testing was conducted to ensure the system is fail-proof under normal operating conditions. The following testing strategies were employed:
• Unit Testing: Individual PHP functions (like password verification or database insertion) were tested in isolation to ensure they returned the expected outputs given specific inputs.
• Integration Testing: Modules were tested together. For example, testing the Room Allocation module to ensure that when a student is assigned a room, the occupancy counter in the rooms table increments correctly.
• Validation Testing: Extensive checks on HTML forms. Ensuring email inputs accept valid email formats, password lengths are enforced, and numeric fields (like fee amounts) reject alphabetic characters.
• Security Testing: Attempting SQL injection via login forms (e.g., using ' OR 1=1 --) to verify that PDO Prepared Statements successfully neutralized the attack. Attempting to access admin URLs without an active session to verify routing security.
LIMITATIONS AND FURTHER ENHANCEMENTS
While the system is highly functional, it currently possesses certain limitations that provide avenues for further development:
• Manual Payment Verification: The system currently relies on the administrator to manually input fee payments. It does not automatically verify bank transfers or process live online payments.
• Lack of Native Mobile App: Although the web interface is mobile-responsive via Bootstrap, there is no dedicated Android or iOS native application, which means features like push notifications are not currently possible.
• Offline Capability: The system requires a continuous network connection to the server. If the local network or server goes down, the administrative staff cannot access the records offline.
SECURITY MECHANISM
Security is paramount when handling student data and financial records. The application implements multiple layers of security:
• Password Cryptography: Plain text passwords are never stored in the database. PHP's native password_hash() function utilizing the robust bcrypt algorithm is used to encrypt passwords during registration.
• SQL Injection Prevention: All database interactions utilize PHP Data Objects (PDO) with strictly enforced Prepared Statements. This completely separates the SQL logic from the user-provided data, rendering SQL injection attacks impossible.
• Cross-Site Scripting (XSS) Mitigation: Any user-generated data (such as complaint text) displayed on the screen is passed through htmlspecialchars(), converting special characters to HTML entities and preventing the execution of malicious JavaScript.
• Session Hijacking Protection: The system utilizes robust PHP session management. Roles are strictly verified on every page load; if a user's role does not match the page requirements, they are immediately redirected.
SNAPSHOTS
The following section contains screenshots of the actual working application, demonstrating the user interface, dashboards, and various functional modules in action.
[INSERT SNAPSHOT 1: Admin Login Screen] 
[INSERT SNAPSHOT 2: Admin Dashboard showing Statistics] 
[INSERT SNAPSHOT 3: Room Allocation Interface] 
[INSERT SNAPSHOT 4: Student Dashboard and Notice Board] 
[INSERT SNAPSHOT 5: Grievance / Complaint Submission Form] 




 

