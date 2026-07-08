<?php

namespace App\Http\Controllers\Site\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Post;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\BlogListCollection;
use App\Http\Resources\BlogDetailCollection;
use Intervention\Image\Facades\Image;

class SiteBlogController extends Controller
{
    /**
     * Display a listing of the resource.
     */
	  public function index(Request $request){
		  
		$sortBy  = $request->get('sortBy', 'created_at'); // default column
		$sortDir = $request->get('sortDir', 'desc');      // default direction

		$query = Post::query();

		$posts = $query->where('status', 'PUBLISHED')   // 👈 condition added
					   ->orderBy($sortBy, $sortDir)
					   ->limit(3)
					   ->get(); // don't forget to execute query

		return new BlogListCollection($posts);
	}
	
	public function blog_list(Request $request){
    $search   = $request->get('search');
    $sortBy   = $request->get('sortBy', 'created_at'); // default column
		$sortDir  = $request->get('sortDir', 'desc');      // default direction
		$perPage  = (int) $request->get('perPage', 10);    // default 10 per page

		$query = Post::query()->where('status', 'PUBLISHED');

		// Apply search if provided
		if (!empty($search)) {
			$query->where(function($q) use ($search) {
				$q->where('title', 'like', "%{$search}%")
				  ->orWhere('body', 'like', "%{$search}%");
			});
		}

		// Apply sorting and pagination
		$posts = $query->orderBy($sortBy, $sortDir)
					   ->paginate($perPage);

		return new BlogListCollection($posts);
	}



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $slug){
        return new BlogDetailCollection(Post::where('slug', $slug)->get());
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
