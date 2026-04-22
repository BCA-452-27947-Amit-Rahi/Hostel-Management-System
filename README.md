# Smart Hostel Management System

A complete hostel management system built with PHP, MySQL, and Bootstrap 5.

## Features

### Admin Features
- Dashboard with statistics and charts
- Student management (approve, deactivate, delete)
- Room management (add, allocate, deallocate)
- Fee management (add fees, record payments, export CSV)
- Complaint management (view and resolve)
- Notice management (add, edit, delete notices)

### Student Features
- Dashboard with profile summary
- Profile management and password change
- View room allocation details
- View fee details and payment history
- Submit and track complaints
- View notices and announcements

## Installation

### Prerequisites
- XAMPP (Apache, MySQL, PHP)
- Web browser
- Text editor (optional)

### Setup Instructions

1. **Extract/Clone the Project**
   - Place the project folder in `C:\xampp\htdocs\Hostel Management System\`

2. **Database Setup**
   - Start XAMPP (Apache and MySQL)
   - Open browser and go to: `http://localhost/Hostel%20Management%20System/setup.php`
   - This will create the database and tables automatically

3. **Access the System**
   - Go to: `http://localhost/Hostel%20Management%20System/`
   - You will be redirected to the login page

## Default Admin Credentials
- **Email:** aaravraj799246@gmail.com
- **Password:** @arnavraj2006

## Project Structure

```
Hostel Management System/
├── config/
│   ├── db.php          # Database configuration
│   └── auth.php         # Authentication functions
├── auth/
│   ├── login.php        # Login page
│   ├── register.php     # Student registration
│   └── logout.php       # Logout handler
├── admin/
│   ├── dashboard.php    # Admin dashboard
│   ├── students.php     # Student management
│   ├── rooms.php        # Room management
│   ├── fees.php         # Fee management
│   ├── complaints.php   # Complaint management
│   └── notices.php      # Notice management
├── student/
│   ├── dashboard.php    # Student dashboard
│   ├── profile.php      # Profile management
│   ├── fees.php         # Fee details
│   ├── complaints.php   # Complaint submission
│   └── notices.php      # View notices
├── includes/
│   ├── header.php       # Common header
│   ├── footer.php       # Common footer
│   └── sidebar.php      # Navigation sidebar
├── setup.php            # Database setup script
├── index.php            # Entry point (redirects to login)
└── README.md            # This file
```

## Database Schema

The system uses 8 main tables:
- `admins` - Administrator accounts
- `students` - Student accounts
- `rooms` - Room information
- `room_allocations` - Room allocation records
- `fees` - Fee records
- `payments` - Payment records
- `complaints` - Student complaints
- `notices` - System notices

## Usage Instructions

### For Admin
1. Login with default credentials
2. Approve pending student registrations
3. Allocate rooms to students
4. Add fee records and manage payments
5. Handle student complaints
6. Post notices and announcements

### For Students
1. Register for a new account
2. Wait for admin approval
3. Login to access dashboard
4. Update profile information
5. View room and fee details
6. Submit complaints if needed
7. Check notices regularly

## Security Features
- Password hashing using PHP's `password_hash()`
- SQL injection prevention with prepared statements
- XSS protection with `htmlspecialchars()`
- Session-based authentication
- Role-based access control

## Technical Specifications
- **Backend:** PHP 8.x
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, Bootstrap 5
- **JavaScript:** Vanilla JS
- **Charts:** Chart.js
- **Icons:** Font Awesome 6
- **Fonts:** Google Fonts (Poppins)

## Browser Compatibility
- Chrome (recommended)
- Firefox
- Safari
- Edge
- Opera

## Support
For issues or questions:
1. Check the error messages displayed
2. Ensure XAMPP is running properly
3. Verify database setup was successful
4. Check file permissions if needed

## License
This project is for educational purposes. Feel free to modify and use as needed.
