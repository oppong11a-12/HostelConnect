# HostelConnect — Admin Control Center (`modules/admin/`)

**Project:** Design and Implementation of a Multi-University Web-Based Student Hostel Booking System in Ghana  
**Target Universities:** AAMUSTED · KNUST · KTU  
**Tagline:** Connecting Students to Their Ideal Accommodation  

---

## Included Modules

1. **System Overview (`dashboard.php`)** — Real-time metrics (total users, students, owners, approved/pending/rejected owners, hostels, rooms, bookings, total/successful/pending payments, verified revenue), visual distribution charts, and recent activity tables.
2. **Owner Application Management (`owner_applications.php`)** — Tabbed verification queue (`All`, `Pending`, `Approved`, `Rejected`) with search and CSRF-protected POST approval/rejection (`actions/approve_owner.php`, `actions/reject_owner.php`).
3. **User Management (`users.php`)** — Searchable, role/status-filterable directory with individual profile inspection and dependency-checked account deletion (`actions/user_actions.php`).
4. **Hostel & Room Management (`hostels.php`)** — University/location filterable hostel directory, room availability inspection, listing status toggling, and dependency-blocked deletion (`actions/hostel_actions.php`).
5. **Booking Management (`bookings.php`)** — Complete reservation ledger linking students, hostels, rooms, amounts, dates, and statuses.
6. **Payment Management (`payments.php`)** — Read-only Paystack transaction ledger without exposing gateway secret keys.
7. **Profile & Security (`profile.php`)** — Administrator details update (`actions/update_profile.php`), password rotation (`actions/change_password.php`), active security posture checklist, and secure logout.
