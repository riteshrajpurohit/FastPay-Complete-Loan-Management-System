# Database Setup

## Quick Start

For a **fresh installation**, simply import the complete schema:

```bash
mysql -u your_user -p < database/schema.sql
```

This will create the database `loan_mgmt` with all tables and fields.

## For Existing Databases

If you have an existing database, the `schema.sql` file includes a **Migration Section** at the bottom that safely adds missing fields. Simply run the entire `schema.sql` file - the migration queries check if columns exist before adding them, so it's safe to run multiple times.

The migration section will:
- Add all wizard-related fields to `customers` table
- Add `purpose` and `preferred_emi_date` to `loan_applications`
- Add `dob` and `name` to `kyc_basic`
- Update `loan_applications.status` enum to include `IN_PROGRESS`
- Make necessary fields nullable for DRAFT support

## Schema Structure

The schema includes:
- User management (users, customers)
- Loan products and applications
- KYC and verification (kyc_basic, kyc_details, biometric_kyc_logs)
- Credit bureau (cibil_reports, bureau_trade_lines)
- Account Aggregator (bank_aa_data, aa_derived_metrics)
- Eligibility evaluations
- Documents management
- Loan accounts and EMI schedules
- Payments and disbursements

All tables use InnoDB engine with UTF8MB4 charset for full Unicode support.

