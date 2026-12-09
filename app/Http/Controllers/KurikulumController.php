<?php

namespace App\Http\Controllers;

class KurikulumController extends Controller
{
    public function show(string $slug)
    {
        $resolved = $this->resolveModuleContext($slug);
        $viewName = 'belajar.kurikulum.' . str_replace('-', '_', $slug);

        if (! $resolved['module'] || ! view()->exists($viewName)) {
            abort(404);
        }

        return view($viewName, [
            'level' => $resolved['level'],
            'module' => $resolved['module'],
            'prevModule' => $resolved['prevModule'],
            'nextModule' => $resolved['nextModule'],
            'totalModules' => $resolved['totalModules'],
            'algoritmaGroups' => $slug === 'algoritma' ? config('kurikulum.algoritma_groups', []) : [],
        ]);
    }

    public function algoritmaSub(string $sub)
    {
        $resolved = $this->resolveModuleContext('algoritma');
        $groups = config('kurikulum.algoritma_groups', []);
        $flatSubs = [];
        $currentGroup = null;
        $currentSub = null;

        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                $entry = array_merge($item, [
                    'group_code' => $group['code'],
                    'group_title' => $group['title'],
                    'group_color' => $group['color'],
                ]);
                $flatSubs[] = $entry;
                if ($item['slug'] === $sub) {
                    $currentGroup = $group;
                    $currentSub = $entry;
                }
            }
        }

        $viewName = 'belajar.kurikulum.algoritma.' . str_replace('-', '_', $sub);
        if (! $currentSub || ! view()->exists($viewName)) {
            abort(404);
        }

        $idx = collect($flatSubs)->search(fn ($item) => $item['slug'] === $sub);

        return view($viewName, [
            'level' => $resolved['level'],
            'module' => $resolved['module'],
            'nextModule' => $resolved['nextModule'],
            'totalModules' => $resolved['totalModules'],
            'algoritmaGroups' => $groups,
            'currentGroup' => $currentGroup,
            'currentSub' => $currentSub,
            'prevSub' => ($idx !== false && $idx > 0) ? $flatSubs[$idx - 1] : null,
            'nextSub' => ($idx !== false && isset($flatSubs[$idx + 1])) ? $flatSubs[$idx + 1] : null,
            'totalSubs' => count($flatSubs),
        ]);
    }

    protected function resolveModuleContext(string $slug): array
    {
        $levels = config('kurikulum.levels', []);
        $flat = [];
        $currentLevel = null;
        $currentModule = null;

        foreach ($levels as $level) {
            foreach ($level['modules'] as $module) {
                $entry = array_merge($module, [
                    'level_id' => $level['id'],
                    'level_code' => $level['code'],
                    'level_title' => $level['title'],
                    'badge_color' => $level['badge_color'],
                ]);
                $flat[] = $entry;
                if ($module['slug'] === $slug) {
                    $currentLevel = $level;
                    $currentModule = $entry;
                }
            }
        }

        $index = collect($flat)->search(fn ($item) => $item['slug'] === $slug);

        return [
            'level' => $currentLevel,
            'module' => $currentModule,
            'prevModule' => $index !== false && $index > 0 ? $flat[$index - 1] : null,
            'nextModule' => $index !== false && isset($flat[$index + 1]) ? $flat[$index + 1] : null,
            'totalModules' => count($flat),
        ];
    }
}
