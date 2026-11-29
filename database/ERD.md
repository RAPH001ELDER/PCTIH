# People's Choice Technology & Innovation Hub (PCTIH) – ERD

```mermaid
erDiagram
  USERS ||--o| MEMBER_PROFILES : has
  USERS ||--o{ EVENT_REGISTRATIONS : makes
  EVENTS ||--o{ EVENT_REGISTRATIONS : receives
  USERS ||--o{ DISCUSSIONS : creates
  DISCUSSIONS ||--o{ COMMENTS : contains
  USERS ||--o{ COMMENTS : writes
  USERS ||--o{ MENTORSHIP_REQUESTS : requests
  USERS ||--o{ NOTIFICATIONS : receives
```

Core tables: users, member_profiles, roles, events, event_registrations, resources, discussions, comments, post_reactions, mentorship_requests, notifications, contact_messages, announcements, attendance, and audit_logs.
