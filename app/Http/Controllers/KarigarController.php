<?php

namespace App\Http\Controllers;

use App\Models\Karigar;
use App\Support\Page;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KarigarController extends Controller
{
    public function index(Request $request)
    {
        $term = mb_substr(trim((string) $request->query('q', '')), 0, 100);
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';
        $work = in_array($request->query('work'), ['assigned', 'available'], true) ? $request->query('work') : 'all';
        $open = fn ($q) => $q->whereHas('item.order', fn ($o) => $o->where('status', '!=', 'delivered'));
        $query = Karigar::withExists('photo')->withCount([
            'assignments as open_dresses_count' => fn ($q) => $q->whereHas('item.order', fn ($o) => $o->where('status', '!=', 'delivered')),
        ]);
        if ($term !== '') $query->where(fn ($q) => $q->where('name', 'like', '%'.$term.'%')->orWhere('phone', 'like', '%'.$term.'%')->orWhere('specialty', 'like', '%'.$term.'%'));
        if ($status !== 'all') $query->where('active', $status === 'active');
        if ($work === 'assigned') $query->whereHas('assignments', $open);
        if ($work === 'available') $query->whereDoesntHave('assignments', $open);
        $karigars = $query->orderByDesc('master_slot')->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();
        $data = compact('karigars', 'term', 'status', 'work');
        return $request->boolean('list') ? view('modules.karigars._table', $data) : Page::render('modules.karigars.index', $data);
    }
    public function create() { return view('modules.karigars._form', ['karigar' => new Karigar(['active' => true])]); }
    public function edit(Karigar $karigar) { return view('modules.karigars._form', compact('karigar')); }
    public function store(Request $request)
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($request, $data) {
            $karigar = Karigar::create(collect($data)->except(['photo', 'remove_photo'])->all());
            $this->savePhoto($request, $karigar);
        });
        return response()->json(['message' => __('team.saved')]);
    }
    public function update(Request $request, Karigar $karigar)
    {
        $data = $this->validated($request);
        if ($karigar->master_slot === 1) $data['active'] = true;
        DB::transaction(function () use ($request, $karigar, $data) {
            $karigar->update(collect($data)->except(['photo', 'remove_photo'])->all());
            $this->savePhoto($request, $karigar);
        });
        return response()->json(['message' => __('team.saved'), 'master_updated' => $karigar->master_slot === 1]);
    }
    public function photo(Karigar $karigar)
    {
        $photo = $karigar->photo()->firstOrFail();
        return response(base64_decode($photo->content), 200, [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
    private function savePhoto(Request $request, Karigar $karigar): void
    {
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $karigar->photo()->updateOrCreate([], ['mime' => $file->getMimeType(), 'content' => base64_encode($file->getContent())]);
        } elseif ($request->boolean('remove_photo')) {
            $karigar->photo()->delete();
        }
    }
    public function show(Karigar $karigar)
    {
        return view('modules.karigars.show', [
            'karigar' => $karigar,
            'assignments' => $karigar->assignments()->with('item.order.customer')
                ->whereHas('item.order', fn ($q) => $q->where('status', '!=', 'delivered'))->latest('id')->get(),
        ]);
    }
    private function validated(Request $request): array
    {
        return $request->validate([
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'specialty' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:1000'],
            'active' => ['required', 'boolean'],
        ]);
    }
}
