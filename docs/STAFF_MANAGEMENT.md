# Staff management

**Agrani Core → All Staff (সকল স্টাফ).** Profiles belong to existing WordPress accounts; there is no second user database.

## Adding someone

1. Agrani Core → Add New Staff, choose the account and continue. For a new person, create the WordPress account first.
2. Fill in the details. Existing public details, such as SmartMag social links, are suggested but not saved until you press Save.
3. Set Profile status to **Approved** and Visibility to **Public**, then save. The profile page and QR code are ready.

**Public designation** is free text and separate from the WordPress role. The role is never shown publicly.

Screens appear in Bengali unless the user has chosen another language in their WordPress profile.

## Status and visibility

| Setting | Public result |
|---|---|
| Approved + Public | Full profile, QR code, linked byline |
| Draft + Public | Same as an author with no staff profile |
| Private | Name and published news only, noindex, no byline link |
| Hidden | Profile URL returns 404, no byline link. The name still appears on their articles |
| Never added as staff | The author archive works as it does today |

## Permissions

| Capability | Who has it |
|---|---|
| `agrani_manage_staff` | Anyone who can edit users (administrators). Editors only if enabled in Staff Settings |
| `agrani_staff_settings` | Anyone who can manage options |

Both are calculated when needed, so stored roles are not modified. A role editor can also grant them individually. Someone who is not an administrator can never edit an administrator's profile.

## Fields

Fields are defined in `includes/class-staff.php` and stored as `agrani_staff_{field}` user meta. All contact fields are optional and labelled as public. The account email is never used.

## Limitations

- Staff cannot edit their own profile; a manager does it.
- Co-Authors Plus is not supported. Each article has its one WordPress author.
