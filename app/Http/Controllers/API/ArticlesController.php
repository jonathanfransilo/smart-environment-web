<?php

namespace App\Http\Controllers\API;

use App\Models\Article;

class ArticlesController extends BaseResourceController
{
    protected string $modelClass = Article::class;
    protected array $rulesStore = [
        'title' => 'required|string',
        'slug' => 'required|string|unique:articles,slug',
        'summary' => 'nullable|string',
        'content' => 'required|string',
        'author_id' => 'nullable|exists:users,id',
        'published_at' => 'nullable|date',
        'status' => 'required|in:draft,published,archived',
    ];
    protected array $rulesUpdate = [
        'title' => 'sometimes|string',
        'slug' => 'sometimes|string|unique:articles,slug',
        'summary' => 'nullable|string',
        'content' => 'sometimes|string',
        'author_id' => 'nullable|exists:users,id',
        'published_at' => 'nullable|date',
        'status' => 'sometimes|in:draft,published,archived',
    ];
    protected array $filterable = ['title','status'];
    protected array $sortable = ['id','published_at'];
    protected ?string $permissionPrefix = 'article';
}
