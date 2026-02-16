<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PostController extends Controller
{
    public function index(Request $request)
    {
        $query = Post::with(['user', 'category', 'tags']);

        if ($request->has('category')) {
            $query->where('category_id', $request->category);
        }

        if ($request->has('tag')) {
            $query->whereHas('tags', function($q) use ($request) {
                $q->where('slug', $request->tag);
            });
        }

        if ($request->has('search')) {
            $query->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%');
        }

        if (!$request->user() || !$request->user()->isAdmin()) {
            $query->where('status', 'published')
                  ->where('published_at', '<=', now());
        }

        $posts = $query->latest('published_at')->paginate(10);

        return response()->json($posts);
    }

    public function show($slug)
    {
        $post = Post::where('slug', $slug)
            ->with(['user', 'category', 'tags', 'comments' => function($query) {
                $query->where('status', 'approved')->with('user');
            }])
            ->firstOrFail();

        $post->increment('views');

        return response()->json($post);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'excerpt' => 'nullable|string|max:500',
            'category_id' => 'required|exists:categories,id',
            'tags' => 'nullable|array',
            'status' => 'required|in:draft,published',
        ]);

        $post = Post::create([
            'title' => $request->title,
            'slug' => Str::slug($request->title),
            'content' => $request->content,
            'excerpt' => $request->excerpt,
            'category_id' => $request->category_id,
            'user_id' => $request->user()->id,
            'status' => $request->status,
            'published_at' => $request->status === 'published' ? now() : null,
        ]);

        if ($request->has('tags')) {
            $post->tags()->attach($request->tags);
        }

        return response()->json($post->load(['user', 'category', 'tags']), 201);
    }

    public function update(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        if ($post->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'content' => 'sometimes|required|string',
            'excerpt' => 'nullable|string|max:500',
            'category_id' => 'sometimes|required|exists:categories,id',
            'tags' => 'nullable|array',
            'status' => 'sometimes|required|in:draft,published',
        ]);

        $post->update($request->only([
            'title', 'content', 'excerpt', 'category_id', 'status'
        ]));

        if ($request->has('title')) {
            $post->slug = Str::slug($request->title);
            $post->save();
        }

        if ($request->has('tags')) {
            $post->tags()->sync($request->tags);
        }

        return response()->json($post->load(['user', 'category', 'tags']));
    }

    public function destroy(Request $request, $id)
    {
        $post = Post::findOrFail($id);

        if ($post->user_id !== $request->user()->id && !$request->user()->isAdmin()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $post->delete();

        return response()->json(['message' => 'Post deleted successfully']);
    }
}
