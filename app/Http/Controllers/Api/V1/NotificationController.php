<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Resources\NotificationListCollection;
use App\Http\Resources\NotificationListDetailCollection;
class NotificationController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request){
		$search  = $request->get('search');
		$sort    = $request->get('sort', 'desc');
		$perPage = (int) $request->get('perPage', 20);
		$filter  = $request->get('filter'); // 'read' | 'unread' | null

		$query = Notification::query()
			->where('notifiable_id', auth('api')->id())
			->where('notifiable_type', auth('api')->user()::class); // ensure correct model

		// read/unread filter
		if ($filter === 'read') {
			$query->whereNotNull('read_at');
		} elseif ($filter === 'unread') {
			$query->whereNull('read_at');
		}

		// search
		if (!empty($search)) {
			$query->where(function ($q) use ($search) {
				$q->where('id', 'like', "%{$search}%")
				  ->orWhere('type', 'like', "%{$search}%")
				  ->orWhere('data->head', 'like', "%{$search}%")
				  ->orWhere('data->body', 'like', "%{$search}%")
				  ->orWhere('data->url', 'like', "%{$search}%")
				  ->orWhere('data->request_id', 'like', "%{$search}%")
				  ->orWhere('data->sender_id', 'like', "%{$search}%");
			});
		}

		$notifications = $query->orderBy('created_at', $sort)->paginate($perPage);

		return new NotificationListCollection($notifications);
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
	
	public function count_notification()
    {
        $userId = auth('api')->id(); 
		

        $unreadCount = Notification::where('notifiable_id', $userId)
            ->whereNull('read_at')
            ->count();

        // "latest" -> last 7 days notifications (you can adjust as needed)
        $latestCount = Notification::where('notifiable_id', $userId)
            ->where('created_at', '>=', now()->subDays(7))
            ->count();

        return response()->json([
            'unread_count' => $unreadCount,
            'latest_count' => $latestCount,
        ]);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
      return new NotificationListDetailCollection(Notification::where('id', $id)->get());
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
	
	public function markAsRead($id){
		$notification = Notification::where('id', $id)
			->where('notifiable_id', auth('api')->id())
			->where('notifiable_type', auth('api')->user()::class)
			->first();

		if (!$notification) {
			return response()->json([
				'status'  => 404,
				'success' => false,
				'message' => 'Notification not found.',
			], 404);
		}

		if (is_null($notification->read_at)) {
			$notification->update(['read_at' => now()]);
		}

		return response()->json([
			'status'  => 200,
			'success' => true,
			'message' => 'Notification marked as read.',
			'data'    => [
				'id'       => $notification->id,
				'read_at'  => $notification->read_at,
			],
		]);
	}
	
	public function bulkMarkAsRead(Request $request){
		$validator = Validator::make($request->all(), [
    'ids'   => 'required|array|min:1',
		'ids.*' => 'uuid|exists:notifications,id',
	], [
		'ids.required' => 'Please select at least one notification to delete.',
		'ids.array'    => 'Invalid request format.',
		'ids.*.exists' => 'One or more notifications do not exist.',
	]);


		if ($validator->fails()) {
			return response()->json([
				'success' => false,
				'status'  => 422,
				'errors'  => $validator->errors(),
			], 422);
		}

		$count = Notification::whereIn('id', $request->ids)
			->where('notifiable_id', auth('api')->id())
			->where('notifiable_type', auth('api')->user()::class)
			->whereNull('read_at')
			->update(['read_at' => now()]);

		return response()->json([
			'success' => true,
			'status'  => 200,
			'message' => "{$count} notification(s) marked as read successfully.",
			'updated_ids' => $request->ids,
		]);
	}



    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id){
		$notification = Notification::find($id);

		if (!$notification) {
			return response()->json([
				'status'  => 404,
				'success' => false,
				'message' => 'Notification not found.',
			]);
		}

		$notification->delete();

		return response()->json([
			'status'  => 200,
			'success' => true,
			'message' => 'Notification deleted successfully.',
		]);
	}

	
	public function bulk_notification_delete(Request $request){
    $rules = [
        'ids'   => 'required|array|min:1',
        'ids.*' => 'uuid|exists:notifications,id',
    ];

    $messages = [
        'ids.required' => 'Please select at least one notification to delete.',
        'ids.array'    => 'Invalid request format.',
        'ids.*.exists' => 'One or more notifications do not exist.',
    ];

    $validator = Validator::make($request->all(), $rules, $messages);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'status'  => 422,
            'errors'  => $validator->errors(),
        ], 422);
    }

    // Delete notifications only for the logged-in user
    $count = Notification::whereIn('id', $request->ids)
        ->where('notifiable_id', auth('api')->id())
        ->where('notifiable_type', auth('api')->user()::class)
        ->delete();

    return response()->json([
        'success'     => true,
        'status'      => 200,
        'message'     => "{$count} notification(s) deleted successfully.",
        'deleted_ids' => $request->ids,
    ]);
}

}
