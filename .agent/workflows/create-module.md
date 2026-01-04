---
description: How to create and structure a new module following clean architecture
---

# Creating New Modules

// turbo-all

## 1. Generate Module Scaffold

```bash
php artisan make:module ModuleName --full --migration
```

This creates:
- Controllers/
- Services/
- Repositories/
- Requests/
- Resources/
- Routes/api.php
- Database/Migrations/
- Config/
- ServiceProvider

## 2. Clean Architecture Rules

### Controllers
- **MUST** use typed Request classes for all endpoints with validation
- **NEVER** use inline `$request->validate([...])`
- Call service methods, not direct model operations
- Use `$this->authorize()` only for simple reads without Request classes

### Request Classes
- One class per action: `CreateXxxRequest`, `UpdateXxxRequest`, etc.
- Implement `authorize()` for permission checks
- Implement `rules()` for validation
- Implement `messages()` for custom error messages

### Services
- Contains business logic
- Injected via constructor
- Uses repository for data access
- Throws exceptions for business rule violations

### Repositories
- Data access only (CRUD operations)
- Extends `BaseRepository`
- No business logic

### Resources
- API response transformation
- Never return raw models

## 3. Example Controller Method

```php
public function store(CreatePostRequest $request): JsonResponse
{
    try {
        $post = $this->postService->create($request->validated());

        activity()
            ->performedOn($post)
            ->causedBy($request->user())
            ->log('Post created');

        return $this->created(
            new PostResource($post),
            'Post created successfully'
        );
    } catch (\Exception $e) {
        return $this->error($e->getMessage(), 400);
    }
}
```

## 4. Register Module

Add to `app/Providers/AppServiceProvider.php`:

```php
Modules\YourModule\YourModuleServiceProvider::class,
```
