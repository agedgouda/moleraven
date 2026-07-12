<?php

namespace App\Livewire\Planets;

use App\Models\Animal;
use App\Models\Character;
use App\Models\CharacterNpc;
use App\Models\CharacterOrganization;
use App\Models\Npc;
use App\Models\NpcOrganization;
use App\Models\Organization;
use App\Models\Planet;
use App\Support\TravellerMap;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Planetary Survey')]
class Show extends Component
{
    public Planet $planet;

    public ?string $notes = null;

    public function mount(): void
    {
        $this->notes = $this->planet->notes;
    }

    public function saveNotes(): void
    {
        $this->planet->update(['notes' => $this->notes ?: null]);
        Flux::toast('Notes saved.');
    }

    /** @return array<string, string>|null */
    #[Computed]
    public function worldData(): ?array
    {
        $api = TravellerMap::getWorldData($this->planet->sector, $this->planet->hex) ?? [];

        $overrides = array_filter([
            'Name' => $this->planet->name_override,
            'UWP' => $this->planet->uwp_override,
            'Allegiance' => $this->planet->allegiance_override,
            'Zone' => $this->planet->zone_override,
            'Stars' => $this->planet->stars_override,
            'Bases' => $this->planet->bases_override,
            'Remarks' => $this->planet->remarks_override,
            'PBG' => $this->planet->pbg_override,
        ], fn ($v) => $v !== null && $v !== '');

        return array_merge($api, $overrides) ?: null;
    }

    /** @return array<string, mixed> */
    #[Computed]
    public function uwp(): array
    {
        $raw = $this->worldData['UWP'] ?? '';

        if (strlen($raw) < 7) {
            return [];
        }

        $starport = $raw[0];
        $size = (int) hexdec($raw[1]);
        $atmo = (int) hexdec($raw[2]);
        $hydro = (int) hexdec($raw[3]);
        $pop = (int) hexdec($raw[4]);
        $gov = (int) hexdec($raw[5]);
        $law = (int) hexdec($raw[6]);
        $tech = strlen($raw) > 8 ? (int) hexdec($raw[8]) : 0;

        return [
            'raw' => $raw,
            'starport' => $starport,
            'size' => $size,
            'atmo' => $atmo,
            'hydro' => $hydro,
            'pop' => $pop,
            'gov' => $gov,
            'law' => $law,
            'tech' => $tech,
            'starportDesc' => self::starportDesc($starport),
            'diameter' => self::diameter($size),
            'gravity' => self::gravity($size),
            'atmoDesc' => self::atmoDesc($atmo),
            'hydroDesc' => self::hydroDesc($hydro),
            'popDesc' => self::popDesc($pop),
            'govDesc' => self::govDesc($gov),
            'lawDesc' => self::lawDesc($law),
            'techDesc' => self::techDesc($tech),
        ];
    }

    /** @return list<string> */
    #[Computed]
    public function tradeCodes(): array
    {
        $remarks = $this->worldData['Remarks'] ?? '';
        $sophontCodes = ['As', 'Dr', 'Hv', 'Kk', 'So', 'Va', 'Zh'];

        return array_values(array_filter(
            explode(' ', trim($remarks)),
            fn ($t) => $t !== ''
                && ! in_array($t, $sophontCodes)
                && ! preg_match('/^\([^)]+\)[W0-5D]?$/', $t)
        ));
    }

    /** @return list<array{name: string, native: bool, status: string}> */
    #[Computed]
    public function sophonts(): array
    {
        $remarks = $this->worldData['Remarks'] ?? '';
        $tokens = array_filter(explode(' ', trim($remarks)));

        $majorRaces = [
            'As' => 'Aslan',
            'Dr' => 'Droyne',
            'Hv' => 'Hiver',
            'Kk' => "K'kree",
            'So' => 'Solomani',
            'Va' => 'Vargr',
            'Zh' => 'Zhodani',
        ];

        $result = [];

        foreach ($tokens as $token) {
            if (isset($majorRaces[$token])) {
                $result[] = [
                    'name' => $majorRaces[$token],
                    'native' => false,
                    'status' => 'Population present',
                ];

                continue;
            }

            if (preg_match('/^\(([^)]+)\)([W0-5D]?)$/', $token, $m)) {
                $result[] = [
                    'name' => $m[1],
                    'native' => true,
                    'status' => match ($m[2]) {
                        'W' => 'Controls world government',
                        '0' => 'Extinct',
                        '1' => 'Minor presence',
                        '2' => 'Significant presence',
                        '3' => 'Moderate presence',
                        '4' => 'Major presence',
                        '5' => 'Dominant presence',
                        'D' => 'Declining',
                        default => 'Population present',
                    },
                ];
            }
        }

        return $result;
    }

    /** @return array{nodes: list<array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}>, links: list<array{source: string, target: string}>} */
    #[Computed]
    public function planetGraph(): array
    {
        /** @var array<string, array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}> $nodeMap */
        $nodeMap = [];

        $makeNode = fn (string $id, string $name, string $label, string $route, ?string $imagePath) => [
            'id' => $id, 'name' => $name, 'label' => $label, 'relation' => null,
            'isCenter' => false, 'ringColor' => null,
            'imageUrl' => $imagePath ? asset('storage/'.$imagePath) : null,
            'route' => $route,
        ];

        foreach (Character::where('last_known_planet_id', $this->planet->id)->get() as $c) {
            $nodeMap['pc-'.$c->id] ??= $makeNode('pc-'.$c->id, $c->name, 'PC', route('pcs.show', $c), $c->image_path);
        }

        foreach (Npc::where('last_known_planet_id', $this->planet->id)->get() as $n) {
            $nodeMap['npc-'.$n->id] ??= $makeNode('npc-'.$n->id, $n->name, 'NPC', route('npcs.show', $n), $n->image_path);
        }

        $orgs = Organization::whereHas('bases', fn ($q) => $q->where('planet_id', $this->planet->id))->get();
        foreach ($orgs as $o) {
            $nodeMap['org-'.$o->id] ??= $makeNode('org-'.$o->id, $o->name, 'Organization', route('organizations.show', $o), $o->image_path);
        }

        $links = [];
        $orgIds = $orgs->pluck('id');

        foreach (CharacterOrganization::whereIn('organization_id', $orgIds)->get() as $co) {
            $pcKey = 'pc-'.$co->character_id;
            $orgKey = 'org-'.$co->organization_id;
            if (! isset($nodeMap[$pcKey])) {
                $c = $co->character;
                $nodeMap[$pcKey] = $makeNode($pcKey, $c->name, 'PC', route('pcs.show', $c), $c->image_path);
            }
            $nodeMap[$orgKey]['relation'] ??= $co->relationship_type->label();
            $links[] = ['source' => $pcKey, 'target' => $orgKey];
        }

        foreach (NpcOrganization::whereIn('organization_id', $orgIds)->get() as $no) {
            $npcKey = 'npc-'.$no->npc_id;
            $orgKey = 'org-'.$no->organization_id;
            if (! isset($nodeMap[$npcKey])) {
                $n = $no->npc;
                $nodeMap[$npcKey] = $makeNode($npcKey, $n->name, 'NPC', route('npcs.show', $n), $n->image_path);
            }
            $links[] = ['source' => $npcKey, 'target' => $orgKey];
        }

        /** @var array<string, array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}> $nodeMap */
        $npcIds = collect($nodeMap)->filter(fn ($n) => $n['label'] === 'NPC')->keys()
            ->map(fn ($k) => (int) str_replace('npc-', '', $k));

        foreach (CharacterNpc::whereIn('npc_id', $npcIds)->get() as $cn) {
            $pcKey = 'pc-'.$cn->character_id;
            $npcKey = 'npc-'.$cn->npc_id;
            if (! isset($nodeMap[$pcKey])) {
                $c = $cn->character;
                $nodeMap[$pcKey] = $makeNode($pcKey, $c->name, 'PC', route('pcs.show', $c), $c->image_path);
            }
            $nodeMap[$npcKey]['relation'] ??= $cn->relationship_type->label();
            $links[] = ['source' => $pcKey, 'target' => $npcKey];
        }

        /** @var list<array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}> $nodes */
        $nodes = array_values($nodeMap);

        return ['nodes' => $nodes, 'links' => $links];
    }

    /** @return Collection<int, Animal> */
    #[Computed]
    public function nativeAnimals()
    {
        return $this->planet->nativeAnimals()->whereNull('parent_animal_id')->orderBy('name')->get();
    }

    /** @return list<array{token: string, color: string, typeDesc: string, tempK: string, mass: string}> */
    #[Computed]
    public function stars(): array
    {
        $raw = $this->worldData['Stars'] ?? '';
        if (blank($raw)) {
            return [];
        }

        $result = [];
        $tokens = preg_split('/\s+/', trim($raw)) ?: [];
        $i = 0;
        $count = count($tokens);

        while ($i < $count) {
            $token = $tokens[$i];

            if ($token === 'D') {
                $result[] = self::describeStar('D', null, 'D');
                $i++;

                continue;
            }

            if (preg_match('/^([OBAFGKM])(\d)$/', $token, $m)) {
                $spectral = $m[1];
                $subtype = (int) $m[2];
                $next = $tokens[$i + 1] ?? '';
                if (in_array($next, ['Ia', 'Ib', 'II', 'III', 'IV', 'V', 'VI'])) {
                    $luminosity = $next;
                    $i += 2;
                } else {
                    $luminosity = 'V';
                    $i++;
                }
                $result[] = self::describeStar($spectral, $subtype, $luminosity);

                continue;
            }

            $i++;
        }

        return $result;
    }

    /** @return array{token: string, color: string, typeDesc: string, tempK: string, mass: string} */
    private static function describeStar(string $spectral, ?int $subtype, string $luminosity): array
    {
        $color = match ($spectral) {
            'O' => 'Blue',
            'B' => 'Blue-White',
            'A' => 'White',
            'F' => 'Yellow-White',
            'G' => 'Yellow',
            'K' => 'Orange',
            'M' => 'Red',
            default => 'White',
        };

        $lumType = match ($luminosity) {
            'Ia', 'Ib' => 'Supergiant',
            'II' => 'Bright Giant',
            'III' => 'Giant',
            'IV' => 'Subgiant',
            'V' => 'Dwarf',
            'VI' => 'Subdwarf',
            default => 'White Dwarf',
        };

        $typeDesc = $spectral === 'D' ? 'White Dwarf' : "{$color} {$lumType}";
        $token = $spectral === 'D' ? 'D' : "{$spectral}{$subtype} {$luminosity}";

        return [
            'token' => $token,
            'color' => $color,
            'typeDesc' => $typeDesc,
            'tempK' => self::stellarTemp($spectral, $subtype ?? 5) !== null
                ? number_format(self::stellarTemp($spectral, $subtype ?? 5)).' K'
                : '—',
            'mass' => self::stellarMass($spectral, $subtype ?? 5, $luminosity) !== null
                ? '~'.self::stellarMass($spectral, $subtype ?? 5, $luminosity).' M☉'
                : '—',
        ];
    }

    private static function stellarTemp(string $spectral, int $subtype): ?int
    {
        $ranges = [
            'O' => [50000, 30000],
            'B' => [30000, 10000],
            'A' => [10000, 7500],
            'F' => [7500, 6000],
            'G' => [6000, 5200],
            'K' => [5200, 3700],
            'M' => [3700, 2400],
        ];

        if (! isset($ranges[$spectral])) {
            return null;
        }

        [$high, $low] = $ranges[$spectral];

        return (int) round($high - ($subtype / 9) * ($high - $low));
    }

    private static function stellarMass(string $spectral, int $subtype, string $luminosity): ?string
    {
        if ($spectral === 'D') {
            return '0.6';
        }

        $ranges = [
            'O' => [60.0, 20.0],
            'B' => [18.0, 3.0],
            'A' => [2.5, 1.8],
            'F' => [1.7, 1.1],
            'G' => [1.1, 0.85],
            'K' => [0.85, 0.6],
            'M' => [0.5, 0.08],
        ];

        if (! isset($ranges[$spectral])) {
            return null;
        }

        [$high, $low] = $ranges[$spectral];
        $mass = $high - ($subtype / 9) * ($high - $low);

        if (in_array($luminosity, ['Ia', 'Ib', 'II', 'III'])) {
            $mass *= 5;
        }

        return $mass >= 10 ? (string) round($mass) : (string) round($mass, 2);
    }

    /** @return list<string> */
    #[Computed]
    public function bases(): array
    {
        $b = $this->worldData['Bases'] ?? '';
        $map = [
            'N' => 'Naval Base',
            'S' => 'IISS Scout Base',
            'W' => 'Imperial Way Station',
            'D' => 'Naval Depot',
            'T' => 'Imperial Consulate',
            'R' => 'IISS Way Station',
            'K' => 'Military Base',
            'M' => 'Military Base (Corp)',
        ];

        $result = [];
        foreach (str_split($b) as $code) {
            if (isset($map[$code])) {
                $result[] = $map[$code];
            }
        }

        return $result;
    }

    #[Computed]
    public function travelZone(): string
    {
        return match ($this->worldData['Zone'] ?? '') {
            'A' => 'Amber',
            'R' => 'Red',
            default => 'Green',
        };
    }

    /** @return array{belts: int, gg: int, popMult: int} */
    #[Computed]
    public function pbg(): array
    {
        $pbg = $this->worldData['PBG'] ?? '000';

        return [
            'popMult' => (int) ($pbg[0] ?? 0),
            'belts' => (int) ($pbg[1] ?? 0),
            'gg' => (int) ($pbg[2] ?? 0),
        ];
    }

    private static function starportDesc(string $code): string
    {
        return match ($code) {
            'A' => 'Excellent — Full repair, refined fuel, shipyard',
            'B' => 'Good — Full repair, refined fuel',
            'C' => 'Routine — Limited repair, unrefined fuel',
            'D' => 'Poor — Minimal facilities, unrefined fuel',
            'E' => 'Frontier — Emergency facilities only',
            'X' => 'No Starport',
            default => 'Unknown',
        };
    }

    private static function diameter(int $size): string
    {
        if ($size === 0) {
            return '< 800 km (Asteroid/Ring)';
        }

        $km = $size * 1600;

        return number_format($km).' km';
    }

    private static function gravity(int $size): string
    {
        return match ($size) {
            0 => 'Negligible',
            1 => '0.05G',
            2 => '0.15G',
            3 => '0.25G',
            4 => '0.35G',
            5 => '0.45G',
            6 => '0.70G',
            7 => '0.90G',
            8 => '1.00G',
            9 => '1.25G',
            10 => '1.40G',
            default => 'Unknown',
        };
    }

    private static function atmoDesc(int $atmo): string
    {
        return match ($atmo) {
            0 => 'None (Vacuum) — Vacc suit required',
            1 => 'Trace — Vacc suit required',
            2 => 'Very Thin, Tainted — Respirator and filter required',
            3 => 'Very Thin — Respirator required',
            4 => 'Thin, Tainted — Filter required',
            5 => 'Thin — Breathable at altitude',
            6 => 'Standard — Breathable',
            7 => 'Standard, Tainted — Filter required',
            8 => 'Dense — Breathable',
            9 => 'Dense, Tainted — Filter required',
            10 => 'Exotic — Hostile to humans',
            11 => 'Corrosive — Hostile to most materials',
            12 => 'Insidious — Defeats standard protection',
            13 => 'Dense, High — High pressure',
            14 => 'Thin, Low',
            15 => 'Unusual',
            default => 'Unknown',
        };
    }

    private static function hydroDesc(int $hydro): string
    {
        if ($hydro === 0) {
            return '0% — Desert World';
        }
        if ($hydro === 10) {
            return '100% — Water World';
        }

        $pct = $hydro * 10;
        $label = match (true) {
            $hydro <= 2 => 'Dry',
            $hydro <= 5 => 'Moderate',
            $hydro <= 7 => 'Wet',
            default => 'Very Wet',
        };

        return "~{$pct}% — {$label}";
    }

    private static function popDesc(int $pop): string
    {
        return match ($pop) {
            0 => 'Unpopulated',
            1 => 'Tens',
            2 => 'Hundreds',
            3 => 'Thousands',
            4 => 'Tens of Thousands',
            5 => 'Hundreds of Thousands',
            6 => 'Millions',
            7 => 'Tens of Millions',
            8 => 'Hundreds of Millions',
            9 => 'Billions',
            10 => 'Tens of Billions',
            11 => 'Hundreds of Billions',
            12 => 'Trillions',
            default => 'Unknown',
        };
    }

    private static function govDesc(int $gov): string
    {
        return match ($gov) {
            0 => 'None',
            1 => 'Company/Corporation',
            2 => 'Participating Democracy',
            3 => 'Self-Perpetuating Oligarchy',
            4 => 'Representative Democracy',
            5 => 'Feudal Technocracy',
            6 => 'Captive Government',
            7 => 'Balkanisation',
            8 => 'Civil Service Bureaucracy',
            9 => 'Impersonal Bureaucracy',
            10 => 'Charismatic Dictator',
            11 => 'Non-Charismatic Leader',
            12 => 'Charismatic Oligarchy',
            13 => 'Religious Dictatorship',
            14 => 'Religious Autocracy',
            15 => 'Totalitarian Oligarchy',
            default => 'Unknown',
        };
    }

    private static function lawDesc(int $law): string
    {
        return match (true) {
            $law === 0 => 'No Law — All weapons permitted',
            $law <= 2 => 'Low — WMD and energy weapons restricted',
            $law <= 4 => 'Moderate — Most heavy weapons restricted',
            $law <= 6 => 'Medium — Personal firearms restricted',
            $law <= 8 => 'High — Most weapons prohibited',
            $law <= 9 => 'Very High — All weapons prohibited',
            default => 'Extreme — Severe personal restrictions',
        };
    }

    private static function techDesc(int $tech): string
    {
        return match (true) {
            $tech <= 0 => 'TL 0 — Primitive (Stone Age)',
            $tech <= 3 => "TL {$tech} — Pre-Industrial",
            $tech <= 6 => "TL {$tech} — Industrial",
            $tech === 7 => 'TL 7 — Pre-Stellar',
            $tech === 8 => 'TL 8 — Jump-Capable',
            $tech <= 11 => "TL {$tech} — Early Stellar",
            $tech <= 14 => "TL {$tech} — Average Stellar",
            default => "TL {$tech} — High Stellar",
        };
    }

    public function render(): View
    {
        return view('livewire.planets.show');
    }
}
