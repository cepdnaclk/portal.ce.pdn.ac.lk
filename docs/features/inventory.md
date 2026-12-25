# Inventory

## Overview

- The inventory lists the department's components, consumables and equipment. These are the three **kinds**.
- Each kind has a tree of categories (**types**) and the **items** in them.
- Staff manage both in the dashboard. Anyone can browse them on the public pages and read them over the API.
- Other systems can write to the inventory over the API with an App Management API key.

## Data Model & Storage

| Kind (URL) | Type model / table | Item model / table | Code prefix |
| --- | --- | --- | --- |
| `components` | `ComponentType` / `component_types` | `ComponentItem` / `component_items` | `CM` |
| `consumables` | `ConsumableType` / `consumable_types` | `ConsumableItem` / `consumable_items` | `CS` |
| `equipment` | `EquipmentType` / `equipment_types` | `EquipmentItem` / `equipment_items` | `EQ` |

- Models are in `app/Domains/Inventory`. `InventoryKind::KINDS` maps each URL name to its models.
- Type fields: `title`, `subtitle`, `description`, `parent_id`, `thumb`.
- Every item has `title`, `type_id`, `quantity`, `price` (LKR) and `thumb`. The other fields depend on the kind:
  - Components: `brand`, `productCode`, `description`, `specifications`, `datasheet`
  - Consumables: `formFactor`, `specifications`, `datasheetURL`
  - Equipment: `brand`, `productCode`, `description`, `specifications`, `instructions`, `isElectrical`, `powerRating`, `width`, `length`, `height`, `weight`
- Each item model declares its fields in `fields()`. Forms, pages, validation, search and the API all read that list.
- Inventory codes are built from IDs: `EQ/11` for a type and `EQ/11/1001` for an item. Type IDs start at 10 and item IDs at 1000.
- A type that has items or child types cannot be deleted.
- Changes are recorded in the activity log.

## Images

- Images are stored on the `public` disk as `inventory/<table>/<file>`. Run `php artisan storage:link` once on the server.
- Uploads must be jpg, png or gif, at most 2 MB and 2048 x 2048 pixels. They are cropped to 360 x 360.
- An item without an image shows its type's image. A type without one shows the image of the nearest parent that has one.
- An image file is deleted when no row uses it any more.

## Permissions

| Permission | Allows |
| --- | --- |
| `user.access.inventory.viewer` | View the dashboard inventory pages |
| `user.access.inventory.editor` | View, create, edit and delete in the dashboard |
| `user.access.inventory` | Both of the above |

- The `Inventory Manager` role and the `Administrator` role have `user.access.inventory`.
- `InventoryRoleSeeder` creates the permissions and the role. It is safe to run again.
- API writes do not use user permissions. They use an API key.

## Pages

Dashboard (`{kind}` is `components`, `consumables` or `equipment`):

- `/dashboard/inventory`
- `/dashboard/inventory/{kind}/types` (also `/create`, `/{id}`, `/edit/{id}`, `/delete/{id}`)
- `/dashboard/inventory/{kind}/items` (also `/create`, `/{id}`, `/edit/{id}`, `/delete/{id}`)

Public, no login. The intranet home page links to them:

- `/inventory/{kind}`: top categories
- `/inventory/{kind}/all`: all items
- `/inventory/{kind}/category/{id}`: one category
- `/inventory/{kind}/item/{id}`: one item

## API

Full schema: [inventory.json](../api/inventory.json). Base path: `/api/inventory/v1/{kind}`.

| Method and path | Purpose | API key |
| --- | --- | --- |
| `GET /types` | List types. Query: `search`, `page` | No |
| `GET /types/{id}` | One type | No |
| `POST /types` | Create a type | Yes |
| `PUT /types/{id}` | Replace a type | Yes |
| `DELETE /types/{id}` | Delete a type (`409` if in use) | Yes |
| `GET /items` | List items. Query: `search`, `type`, `page` | No |
| `GET /items/{id}` | One item | No |
| `POST /items` | Create an item | Yes |
| `PUT /items/{id}` | Replace an item | Yes |
| `DELETE /items/{id}` | Delete an item | Yes |

- Lists return 20 rows per page. `type` matches that category only, not its sub categories.
- `price` is returned only to requests with a valid `X-API-KEY` that has the `inventory` scope. Public responses leave it out.

### Create an API key

1. Go to **Services > Apps > App Management** in the dashboard. This needs `user.access.services.apps`.
2. Create an app and tick the **Inventory** scope. For an existing app, tick it on the app's **Keys** page.
3. Generate a key on the **Keys** page and copy it. It is shown only once.

Send the key in the `X-API-KEY` header. A missing, wrong, revoked or expired key gets `401`. A key whose app lacks the `inventory` scope gets `403`.

```bash
curl -X POST https://portal.ce.pdn.ac.lk/api/inventory/v1/components/types \
  -H "X-API-KEY: <your-api-key>" -H "Accept: application/json" \
  -d "title=Resistors"
```

### Updating and images

- `PUT` replaces the record. A text or number field that is left out is cleared, and `isElectrical` becomes false. Leaving out `parent_id` moves a type to the top level.
- The image is kept unless a new one is sent.
- PHP does not read files from a `PUT` request. To send an image, use a multipart `POST` with `_method=PUT`:

```bash
curl -X POST https://portal.ce.pdn.ac.lk/api/inventory/v1/equipment/items/1001 \
  -H "X-API-KEY: <your-api-key>" -H "Accept: application/json" \
  -F "_method=PUT" -F "title=Table saw" -F "type_id=11" -F "thumb=@saw.jpg"
```

## Release Steps

1. Back up the portal database.
2. Deploy the code and run `php artisan migrate`. Existing apps get the `email` scope only.
3. Run `php artisan db:seed --class="Database\Seeders\Roles\InventoryRoleSeeder"`.
4. Run `php artisan storage:link` if it was never run.
5. Merge the data from the old system with SQL (see below).
6. Copy the old `public/img/<table>/` folders to `storage/app/public/inventory/<table>/`.
7. Open a few items of each kind and compare row counts with the old database.
8. Assign the `Inventory Manager` role, and give API clients a key with the `Inventory` scope.

### Merging the old data

There is no import command. When writing the SQL:

- `component_type_id`, `consumable_type_id` and `equipment_type_id` become `type_id`.
- Leave out the old `code` column.
- Keep the old IDs, so that inventory codes stay the same.
- Insert types with `parent_id` NULL, then set the parents, then insert items.
- Store `thumb` as `inventory/<table>/<file name>`.
- The target tables must not hold other rows with the same IDs.

## Sample Data

`php artisan inventory:seed --images=/path/to/old/public/img` loads sample rows for development. Do not use it before a real data merge.
