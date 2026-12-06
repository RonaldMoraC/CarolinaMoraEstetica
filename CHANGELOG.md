# CHANGELOG.md

## [2.0.0] - 2026-12-06
### Added
- **Clinical History Module:** Complete capture, storage, and retrieval of clinical records linked to appointments.
- **In-Progress Modifications:** Support for adding extra services and products during appointment execution (IN_PROGRESS state) with stock control and transactional consistency.
- **Billing System:** Integrated invoice generation from appointments with financial idempotency and POS payment registration.
- **Security:** RBAC-based access control for all clinical and billing endpoints; input sanitization and audit logging implementation.
- **Infrastructure:**
  - Database migrations for `clinical_history`, `invoice_item`, `appointment_product`, and `appointment_service_extra`.
  - PHPUnit integration tests for end-to-end flow verification.
  - RFC 7807 error handling for all API endpoints.

### Changed
- **Architecture:** Updated `CaptureClinicalHistoryUseCase` to support Clean Architecture principles with robust dependency injection.

### Fixed
- Resolved database environment mismatches and schema column mapping issues in the appointment system.
- Fixed DI container configuration for clinical and billing use cases.
