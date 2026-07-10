<?php

namespace App\Livewire\Connections;

use App\Models\Character;
use App\Models\CharacterNpc;
use App\Models\CharacterOrganization;
use App\Models\Npc;
use App\Models\NpcOrganization;
use App\Models\Organization;
use App\Models\OrganizationOrganization;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public-map', ['title' => 'Encyclopedia Galactica'])]
#[Title('Encyclopedia Galactica')]
class Map extends Component
{
    /** @return array{nodes: array<int, array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}>, links: array<int, array{source: string, target: string}>} */
    #[Computed]
    public function graphData(): array
    {
        /** @var array<string, array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}> $nodeMap */
        $nodeMap = [];

        foreach (Character::all() as $c) {
            $nodeMap['pc-'.$c->id] = ['id' => 'pc-'.$c->id, 'name' => $c->name, 'label' => 'PC', 'relation' => null, 'isCenter' => false, 'ringColor' => null, 'imageUrl' => $c->image_path ? asset('storage/'.$c->image_path) : null, 'route' => route('pcs.show', $c)];
        }
        foreach (Npc::all() as $n) {
            $nodeMap['npc-'.$n->id] = ['id' => 'npc-'.$n->id, 'name' => $n->name, 'label' => 'NPC', 'relation' => null, 'isCenter' => false, 'ringColor' => null, 'imageUrl' => $n->image_path ? asset('storage/'.$n->image_path) : null, 'route' => route('npcs.show', $n)];
        }
        foreach (Organization::all() as $o) {
            $nodeMap['org-'.$o->id] = ['id' => 'org-'.$o->id, 'name' => $o->name, 'label' => 'Organization', 'relation' => null, 'isCenter' => false, 'ringColor' => null, 'imageUrl' => $o->image_path ? asset('storage/'.$o->image_path) : null, 'route' => route('organizations.show', $o)];
        }

        $links = [];

        foreach (CharacterNpc::all() as $cn) {
            $links[] = ['source' => 'pc-'.$cn->character_id, 'target' => 'npc-'.$cn->npc_id];
            $nodeMap['npc-'.$cn->npc_id]['relation'] ??= $cn->relationship_type->label();
        }
        foreach (CharacterOrganization::all() as $co) {
            $links[] = ['source' => 'pc-'.$co->character_id, 'target' => 'org-'.$co->organization_id];
            $nodeMap['org-'.$co->organization_id]['relation'] ??= $co->relationship_type->label();
        }
        foreach (NpcOrganization::all() as $no) {
            $links[] = ['source' => 'npc-'.$no->npc_id, 'target' => 'org-'.$no->organization_id];
        }
        foreach (OrganizationOrganization::all() as $oo) {
            $links[] = ['source' => 'org-'.$oo->organization_id, 'target' => 'org-'.$oo->related_organization_id];
        }

        /** @var list<array{id: string, name: string, label: string, relation: string|null, isCenter: bool, ringColor: null, imageUrl: string|null, route: string}> $nodes */
        $nodes = array_values($nodeMap);

        return ['nodes' => $nodes, 'links' => $links];
    }

    public function render(): View
    {
        return view('livewire.connections.map');
    }
}
