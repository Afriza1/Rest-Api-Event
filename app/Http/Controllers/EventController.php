<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;

class EventController extends Controller
{
    // GET /events (public) — search, filter, sort, pagination + cache 30s
    public function index(Request $request)
    {
        // Normalisasi param
        $search = trim((string) $request->query('search', ''));
        $status = $request->query('status'); // draft/published
        $sort   = $request->query('sort', 'start_datetime'); // start_datetime/title
        $dir    = strtolower($request->query('dir', 'asc')); // asc/desc
        $per    = (int) $request->query('per_page', 10);

        if (!in_array($sort, ['start_datetime','title'])) $sort = 'start_datetime';
        if (!in_array($dir, ['asc','desc'])) $dir = 'asc';
        if ($per < 1 || $per > 100) $per = 10;

        // Key cache berdasar query
        $cacheKey = 'events:list:' . md5(json_encode([
            's'=>$search,'st'=>$status,'sort'=>$sort,'dir'=>$dir,'per'=>$per,'page'=>$request->query('page',1)
        ]));

        return Cache::remember($cacheKey, 30, function () use ($search, $status, $sort, $dir, $per) {
            $q = Event::query();

            if ($search !== '') {
                // MySQL: like (kalau Postgres pakai ilike)
                $q->where('title', 'like', "%{$search}%");
            }
            if ($status) {
                $q->where('status', $status);
            }

            $q->orderBy($sort, $dir);
            return response()->json($q->paginate($per));
        });
    }

    // GET /events/{id} (public)
    public function show($id)
    {
        $event = Event::findOrFail($id);
        return response()->json($event);
    }

    // POST /events (admin/organizer)
    public function store(StoreEventRequest $request)
    {
        $data = $request->validated();
        $user = auth('api')->user();

        // organizer: paksa menjadi pemilik
        if ($user->role === 'organizer') {
            $data['organizer_id'] = $user->id;
        }
        // admin: boleh set organizer_id; jika tidak diisi, fallback ke dirinya
        if ($user->role === 'admin') {
            $data['organizer_id'] = $data['organizer_id'] ?? $user->id;
        }

        $event = Event::create($data);

        // invalidasi cache list
        Cache::flush();

        return response()->json($event, 201);
    }

    // PUT /events/{id} (owner/admin)
    public function update(UpdateEventRequest $request, $id)
    {
        $event = Event::findOrFail($id);
        $user  = auth('api')->user();

        if ($user->role !== 'admin' && $event->organizer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $data = $request->validated();

        // organizer tidak boleh pindah kepemilikan
        if ($user->role !== 'admin') {
            unset($data['organizer_id']);
        }

        $event->update($data);

        Cache::flush();

        return response()->json($event->fresh());
    }

    // DELETE /events/{id} (owner/admin)
    public function destroy($id)
    {
        $event = Event::findOrFail($id);
        $user  = auth('api')->user();

        if ($user->role !== 'admin' && $event->organizer_id !== $user->id) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        $event->delete();

        Cache::flush();

        return response()->json(['message' => 'Event deleted']);
    }
}

