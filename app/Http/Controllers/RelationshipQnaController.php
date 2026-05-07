<?php

namespace App\Http\Controllers;

use App\Support\JmI18n;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class RelationshipQnaController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Access: ACTIVE + HYPE sahaja
        if (!($user->isActive() || $user->isHype())) {
            abort(403);
        }

        $locale = JmI18n::locale();

        $typesToShow = $this->typesToShowForUser($user);

        $rows = DB::table('relationship_qnas')
            ->select(['relationship_type', 'phase', 'sort_order', 'question', 'answer'])
            ->where('locale', $locale)
            ->whereIn('relationship_type', $typesToShow)
            ->orderBy('relationship_type')
            ->orderBy('phase')
            ->orderBy('sort_order')
            ->get();

        // group: type => phase => items
        $grouped = [];
        foreach ($rows as $r) {
            $grouped[$r->relationship_type][$r->phase][] = $r;
        }

        return view('profile.faq', [
            'user' => $user,
            'locale' => $locale,
            'typesToShow' => $typesToShow,
            'grouped' => $grouped,
        ]);
    }

    /**
     * Determine which relationship QnA types to show.
     *
     * single   => monogami
     * poligami => poligami
     * terbuka  => monogami + poligami
     *
     * @return array<int, string>
     */
    private function typesToShowForUser($user): array
    {
        $path = (string) ($user->path ?? '');
        $maritalStatus = (string) ($user->marital_status ?? '');

        // explicit by path (most reliable in this app)
        if (in_array($path, ['monogami', 'wanita_monogami'], true)) {
            return ['monogami'];
        }
        if (in_array($path, ['poligami', 'wanita_poligami'], true)) {
            return ['poligami'];
        }
        if ($path === 'wanita_terbuka') {
            return ['monogami', 'poligami'];
        }

        // fallback by marital status
        if ($maritalStatus === 'single') {
            return ['monogami'];
        }

        return ['monogami', 'poligami'];
    }
}

