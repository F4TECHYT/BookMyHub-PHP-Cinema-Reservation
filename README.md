# 🎬 BookMyHub - Movie & Auditorium Booking System

## Professional Movie Ticket Booking & Auditorium Reservation Platform

### 🌟 Features

#### For Users:
- **Movie Bookings**
  - Browse movies by language
  - View available showtimes
  - Select seats with visual seat map
  - Dynamic pricing by seat class (Premium, Gold, Silver, Ordinary)
  - Real-time seat availability
  - Booking history with cancellation option
  
- **Auditorium Bookings**
  - Browse available auditoriums
  - Hourly booking system
  - Date and time selection
  - Profile completion validation (phone & address required)
  - Booking management and cancellation
  
- **User Management**
  - Secure authentication (Login/Signup)
  - Profile management with personal information
  - Password change functionality
  - Booking history tracking
  - Watchlist for favorite movies
  - Notifications system

#### For Administrators:
- **Dashboard**
  - Quick stats (Total movies, bookings, users, showtimes)
  - Overview of all bookings
  - Active user sessions tracking
  
- **Movie Management**
  - Add/Edit/Delete movies
  - Upload movie posters
  - Set base ticket prices
  - Manage showtimes (date & time)
  - Language categorization
  
- **Auditorium Management**
  - Add/Edit/Delete auditoriums
  - Upload auditorium images
  - Set hourly rental rates
  - Manage capacity
  - Location tracking
  
- **Booking Management**
  - View all movie bookings
  - View all auditorium bookings
  - Confirm/Cancel bookings
  - Track booking status

### 🗄️ Database Structure

**Core Tables:**
1. `tableuser` - User accounts and profiles
2. `tableevent` - Movies/Events with posters and prices
3. `movie_shows` - Movie showtimes (date, time, seats)
4. `tablebooking` - Movie ticket bookings
5. `tableauditorium` - Auditorium halls with pricing
6. `auditorium_bookings` - Auditorium reservations

**Supporting Tables:**
7. `languages` - Available movie languages
8. `tablewishlist` - User movie watchlists
9. `notifications` - User notifications
10. `tablepayment` - Payment records
11. `tablereview` - Movie reviews and ratings
12. `user_sessions` - Active login sessions

### 🎨 Pricing System

**Movie Tickets:**
- Base Price (set by admin per movie)
- Premium Class: Base + ₹200
- Gold Class: Base + ₹150
- Silver Class: Base + ₹100
- Ordinary Class: Base + ₹50

**Auditoriums:**
- Hourly pricing (set by admin per auditorium)
- Flexible booking duration
- Dynamic total calculation

### 📁 Project Structure

```
BookMyHub/
├── account/          # User account management
│   ├── account.php            # User dashboard
│   ├── bookings.php           # Booking history
│   ├── cancel_booking.php     # Booking cancellation API
│   ├── profile_settings.php   # Profile management
│   ├── watchlist.php          # Saved movies
│   └── notifications.php      # User notifications
├── admin/            # Admin panel
│   ├── admin.php              # Main dashboard
│   ├── manage_movies.php      # Movie CRUD operations
│   ├── manage_auditoriums.php # Auditorium CRUD
│   └── manage_showtimes.php   # Showtime management
├── auditoriums/      # Auditorium booking
│   ├── auditoriums.php        # Browse auditoriums
│   └── book_auditorium.php    # Booking interface
├── movies/           # Movie booking
│   ├── movies.php             # Language selection
│   ├── movies_list.php        # Movies by language
│   ├── seats.php              # Seat selection
│   └── seats_book.php         # Booking processing
├── auth/             # Authentication
│   ├── login_process.php      # Login handler
│   ├── signup_process.php     # Registration handler
│   └── logout.php             # Session termination
├── app/              # Core application
│   ├── db.php                 # Database connection & schema
│   ├── header.php             # Common header with nav
│   └── footer.php             # Common footer
├── shared/           # Shared utilities
│   ├── helpers.php            # Helper functions
│   └── breadcrumbs.php        # Breadcrumb navigation
├── public/           # Static assets
│   ├── assets/                # CSS, JS, images
│   └── uploads/               # User uploads (posters, photos)
└── index.php         # Entry point
```

### 🚀 Installation

1. **Setup WAMP/XAMPP/MAMP**
   - Install and start Apache & MySQL

2. **Clone Project**
   ```bash
   git clone <repository-url>
   cd BookMyHub
   ```

3. **Database Setup**
   - Database is created automatically on first run
   - All tables are created automatically
   - No manual SQL import needed!

4. **Configuration**
   - Edit `app/db.php` if using non-default MySQL credentials:
   ```php
   $host = "localhost";
   $user = "root";
   $pass = "";
   $db   = "bookmyhub";
   ```

5. **Access Application**
   - Open browser: `http://localhost/Project/`
   - Default admin: Create via signup and manually set role='admin' in database

### 🔒 Security Features

- ✅ Password hashing (bcrypt)
- ✅ Session management
- ✅ SQL injection protection (prepared statements)
- ✅ XSS protection (htmlspecialchars)
- ✅ User authentication required for bookings
- ✅ Admin role verification
- ✅ Booking ownership validation

### 💻 Technology Stack

**Backend:**
- PHP 7.4+
- MySQL 5.7+
- Session-based authentication

**Frontend:**
- HTML5
- CSS3 (Custom variables, Grid, Flexbox)
- Vanilla JavaScript (ES5 compatible)
- Responsive design

**Libraries:**
- None! Pure vanilla code for maximum performance

### 🎨 Design Principles

- **Modern & Clean**: Professional UI with smooth transitions
- **Responsive**: Works on desktop, tablet, and mobile
- **Accessible**: Clear labels, proper contrast, keyboard navigation
- **Fast**: Optimized queries, minimal dependencies
- **Intuitive**: Clear user flows, helpful error messages

### 📝 Recent Updates

**v2.0 (October 2025)**
- ✅ Complete booking cancellation system
- ✅ Auditorium booking with profile validation
- ✅ Movie seat pricing by class
- ✅ Watchlist functionality with visual feedback
- ✅ Professional toast notifications
- ✅ Enhanced admin panel with statistics
- ✅ Code cleanup and optimization
- ✅ Removed test files and documentation bloat
- ✅ Improved security (removed demo OTP)
- ✅ ES5 compatibility for older browsers

### 🐛 Known Issues & Solutions

**Issue: Watchlist button not working**
- **Solution**: Hard refresh (Ctrl+Shift+R) to clear browser cache

**Issue: Bookings page error**
- **Solution**: Ensure all tables exist (they're created automatically by db.php)

**Issue: Images not showing**
- **Solution**: Check `public/uploads/` folder permissions

### 📞 Support

For issues or questions:
1. Check browser console for JavaScript errors
2. Check Apache error logs for PHP errors
3. Verify database tables exist
4. Clear browser cache and hard refresh

### 📄 License

Proprietary - BookMyHub © 2025

### 🎯 Future Enhancements

- [ ] Payment gateway integration (Razorpay/Stripe)
- [ ] Email notifications (booking confirmations, reminders)
- [ ] SMS notifications for booking updates
- [ ] Movie ratings and reviews
- [ ] Advanced search and filters
- [ ] Multi-language support (i18n)
- [ ] Mobile app (React Native)
- [ ] QR code ticket generation
- [ ] Loyalty program and discounts
- [ ] Social media integration

---

**Made with ❤️ for movie lovers and event organizers**

