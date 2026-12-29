# List items CRUD and class-based school lists

This file records the List items work so the change is easy to follow later.

## What changed, in simple terms

**List items** is now the master list of things a child must bring. Staff can add, view, edit, and delete those items.

Each item has:
- a name
- an optional description
- **Applies to**: All classes, Nursery, ECD, or Pre-Primary

There is no amount and no Active checkbox. If the item is on the list, it is active.

Each child’s **school list** is copied from that master list. When staff change List items, or a child changes class, the live checklists update for the correct children.

## How the sync works

1. The catalog item stores `school_class_id`. Empty means All classes.
2. `GenerateLearnerEnrolmentItems` now **syncs** a child’s list instead of creating it only once.
3. New matching items are added as outstanding.
4. Outstanding items that no longer apply are removed.
5. Received marks stay unchanged when the item still applies.
6. Delete is blocked if any live learner has already received the item.

## Files changed and why

### Database
- `database/migrations/2026_12_27_201825_add_school_class_id_to_enrolment_items_table.php`  
  Adds the class link. `null` means the item applies to every class.

### Models and catalog matching
- `app/Models/EnrolmentItem.php`  
  Adds the class relationship, class matching, Applies to label, and unique code generation.
- `app/Models/SchoolClass.php`  
  Adds the reverse relationship to list items.
- `app/Models/LearnerEnrolmentItem.php`  
  Live lists now show only active items that match the child’s current class.
- `database/factories/EnrolmentItemFactory.php`  
  New factory rows default to All classes.
- `database/seeders/EnrolmentItemSeeder.php`  
  Term 1–3 toiletries stay All classes.

### Sync and delete rules
- `app/Actions/GenerateLearnerEnrolmentItems.php`  
  Creates or updates live school lists when applications, catalog items, or school list pages change.
- `app/Actions/DeleteEnrolmentItem.php`  
  Blocks delete after a received mark, otherwise removes outstanding live rows and retires or deletes the catalog item.

### Admin screens
- `app/Http/Controllers/Admin/EnrolmentItemController.php`  
  Full create, read, update, and delete for List items.
- `app/Http/Requests/StoreEnrolmentItemRequest.php`  
  Validates new items.
- `app/Http/Requests/UpdateEnrolmentItemRequest.php`  
  Validates edits and blocks Applies to changes that would hide a received mark.
- `app/Policies/EnrolmentItemPolicy.php`  
  Allows create and delete for active items.
- `routes/web.php`  
  Uses a resource route for enrolment items.
- `resources/views/admin/enrolment-items/index.blade.php`  
  Shows Item, Description, and Applies to, plus New list item.
- `resources/views/admin/enrolment-items/_form.blade.php`  
  Shared name, description, and Applies to fields.
- `resources/views/admin/enrolment-items/create.blade.php`  
  Create form.
- `resources/views/admin/enrolment-items/edit.blade.php`  
  Edit form.
- `resources/views/admin/enrolment-items/show.blade.php`  
  Item details with Edit and Delete.

### Related pages
- `app/Http/Controllers/Admin/SchoolListController.php`  
  Missing filter now looks for outstanding list items, not only toiletries.
- `resources/views/admin/school-lists/index.blade.php`  
  Updated wording and filters.
- `resources/views/admin/dashboard.blade.php`  
  Incomplete school lists hint now says list items.
- `app/Http/Controllers/Admission/LearnerController.php`  
  Learner profile syncs the current school list before showing it.
- `app/Http/Controllers/Admission/SchoolClassController.php`  
  A class cannot be deleted while list items still use it.

### Tests
- `tests/Feature/ListItemResourceTest.php`  
  Covers CRUD, class matching, sync, delete blocking, and class changes.
- `tests/Feature/SchoolListTrackingTest.php`  
  Updated for the new List items columns and catalog edits.
