<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use App\Http\Requests\StoreThreadRequest;
use App\Http\Requests\UpdateThreadRequest;
use App\Models\Thread;
use App\Models\Message;
use Illuminate\Support\Facades\DB;

class ThreadController extends Controller
{
    /**
     * Display the top page with threads and activity calendar
     */
    public function index(): InertiaResponse
    {
        $threads = Thread::orderBy('id', 'desc')->get(['id', 'title']);

        // Get authenticated user ID
        $userId = auth()->id();

        // Aggregate user message activity by date for the past year
        $activity = DB::table('messages')
            ->selectRaw('DATE(created_at) as date, COUNT(*) as count')
            ->where('sender', 1)
            ->whereNotNull('audio_file_path')
            ->where('created_at', '>=', now()->subDays(364)->startOfDay())
            ->groupBy('date')
            ->pluck('count', 'date');

        return Inertia::render('Top', [
            'threads' => $threads,
            'activity' => $activity,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Create a new conversation thread
     */
    public function store()
    {
        // Create new thread with current timestamp as title (Asia/Tokyo timezone)
        $currentTimestamp = now()->setTimezone('Asia/Tokyo')->format('Y-m-d H:i:s');
        $thread = Thread::create([
            'title' => $currentTimestamp,
        ]);
        // Redirect to the newly created thread
        return redirect()->route('thread.show', ['threadId' => $thread->id]);
    }

    /**
     * Display conversation thread with messages
     */
    public function show(int $threadId)
    {
        $conversationMessages = Message::where('thread_id', $threadId)->get();
        $allThreads = Thread::orderBy('id', 'desc')->get(['id', 'title']);
        return Inertia::render('Thread/Show', [
            'threadId' => $threadId,
            'threads' => $allThreads,
            'messages' => $conversationMessages,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Thread $thread) {}

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateThreadRequest $request, Thread $thread)
    {
        $thread->title = $request->input('title');
        $thread->save();
        return response()->noContent();
    }

    /**
     * Delete a conversation thread
     */
    public function destroy(Thread $thread)
    {
        $thread->delete(); // Associated messages are automatically deleted via DB cascade
        return response()->noContent();
    }
}
