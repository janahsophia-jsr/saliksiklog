## My system: SaliksikLog: Faculty Research Output

**Developer:** Janah Sophia Rosario (BSIT-3A)

### The problem in my own words
The LCC research office struggles to gather accurate data for accreditation because they collect publications and presentations via annual manual memos, which results in incomplete lists. **SaliksikLog will fix this by providing a continuous tracking portal where faculty members record their research outputs year-round, giving the administration real-time, complete compliance data.**

### Roles

| Role | What they can do |
| --- | --- |
| Faculty | Manage their own faculty profile details, perform full CRUD on their own publications and presentations, and view verification statuses. |
| Research director | Oversee all institutional entries, manage the entire system's faculty listings, and mark records as verified to lock them from further faculty modification. |

### Resources (my database tables)

| Resource | Fields |
| --- | --- |
| users | id, email, password_hash, role ('Research director', 'Faculty'), department, created_at |
| faculty_profiles | id, user_id, first_name, last_name, rank_or_title, contact_number |
| publications | id, user_id, title, author_list, venue_or_journal, publication_year, type ('journal', 'book chapter'), status ('pending', 'verified') |
| presentations | id, user_id, title, presenter_name, conference_name, presentation_date, type ('conference'), status ('pending', 'verified') |

### Key feature
**The system aggregates and displays research output counts per department per year, clearly split by type (journal, conference, book chapter).** This metrics calculation must be executed directly in PHP via SQL aggregation queries to guarantee data accuracy, protect raw entries from tampering, and dynamically deliver authentic statistical reports regardless of client-side React configurations.

### Rules (who can do what)
- Faculty can only create, read, update, or delete their own publication and presentation logs.
- Faculty are strictly blocked from editing or deleting any entry once its status has been marked as verified by the Research director.
- The Research director can view all system wide records, perform CRUD operations on any profile, and toggle the verification statuses, but standard faculty users cannot verify records.
