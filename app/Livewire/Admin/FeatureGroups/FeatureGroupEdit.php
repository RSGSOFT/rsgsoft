<?php

namespace App\Livewire\Admin\FeatureGroups;

use App\Actions\Admin\Catalog\DeleteCatalogRecord;
use App\Actions\Admin\Catalog\DeletionBlocked;
use App\Actions\Admin\Catalog\SaveFeature;
use App\Actions\Admin\Catalog\SaveFeatureGroup;
use App\Livewire\Admin\Concerns\AuthorizesAdmin;
use App\Livewire\Admin\Concerns\SuggestsSlugs;
use App\Livewire\Admin\Forms\FeatureForm;
use App\Livewire\Admin\Forms\FeatureGroupForm;
use App\Models\Feature;
use App\Models\FeatureGroup;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Feature group form plus the group's features (added and edited in a panel on the same screen).
 */
#[Layout('components.layouts.admin')]
class FeatureGroupEdit extends Component
{
    use AuthorizesAdmin, SuggestsSlugs;

    #[Locked]
    public ?int $featureGroupId = null;

    public FeatureGroupForm $form;

    public FeatureForm $featureForm;

    /**
     * Whether the feature panel is open.
     */
    #[Locked]
    public bool $editingFeature = false;

    /**
     * Feature being edited in the panel; null while adding a new one.
     */
    #[Locked]
    public ?int $featureId = null;

    #[Locked]
    public ?int $confirmingFeatureDeleteId = null;

    #[Locked]
    public ?string $flash = null;

    #[Locked]
    public string $flashType = 'success';

    public function mount(?FeatureGroup $featureGroup = null): void
    {
        $featureGroup = $featureGroup?->exists ? $featureGroup : null;
        $this->featureGroupId = $featureGroup?->getKey();
        $this->form->fillFrom($featureGroup);
        $this->featureForm->fillFrom(null);

        $status = session('admin.status');
        $this->flash = is_string($status) ? $status : null;
    }

    /**
     * A new group opens its edit screen so features can be added right away.
     */
    public function save(SaveFeatureGroup $saveFeatureGroup): void
    {
        $this->form->validateFor($this->featureGroupId);

        $isNew = $this->featureGroupId === null;
        $group = $saveFeatureGroup->handle($this->featureGroup(), $this->form->payload());

        session()->flash('admin.status', $isNew ? __('admin.feature_groups.created_add_features') : __('admin.common.saved'));

        if ($isNew) {
            $this->redirectRoute('admin.feature-groups.edit', ['featureGroup' => $group]);

            return;
        }

        $this->redirectRoute('admin.feature-groups.index');
    }

    public function addFeature(): void
    {
        $this->requireGroup();

        $this->featureId = null;
        $this->featureForm->fillFrom(null);
        $this->editingFeature = true;
    }

    public function editFeature(int $id): void
    {
        $feature = $this->requireGroup()->features()->findOrFail($id);

        $this->featureId = $feature->getKey();
        $this->featureForm->fillFrom($feature);
        $this->editingFeature = true;
    }

    public function cancelFeature(): void
    {
        $this->editingFeature = false;
        $this->featureId = null;
        $this->featureForm->fillFrom(null);
    }

    public function saveFeature(SaveFeature $saveFeature): void
    {
        $group = $this->requireGroup();
        $feature = $this->featureId === null ? null : $group->features()->findOrFail($this->featureId);

        $this->featureForm->validateFor($this->featureId);

        $saveFeature->handle($group, $feature, $this->featureForm->payload());

        $this->cancelFeature();
        $this->flash = __('admin.feature_groups.feature_saved');
        $this->flashType = 'success';
    }

    public function confirmDeleteFeature(int $id): void
    {
        $this->confirmingFeatureDeleteId = $this->requireGroup()->features()->findOrFail($id)->getKey();
    }

    public function cancelDeleteFeature(): void
    {
        $this->confirmingFeatureDeleteId = null;
    }

    public function deleteFeature(DeleteCatalogRecord $delete): void
    {
        $feature = $this->featureBeingDeleted();
        $this->confirmingFeatureDeleteId = null;

        if ($feature === null) {
            return;
        }

        try {
            $delete->handle($feature);

            if ($this->featureId === $feature->getKey()) {
                $this->cancelFeature();
            }

            $this->flash = __('admin.feature_groups.feature_deleted');
            $this->flashType = 'success';
        } catch (DeletionBlocked $exception) {
            $this->flash = $exception->getMessage();
            $this->flashType = 'error';
        }
    }

    public function render(): View
    {
        $group = $this->featureGroup();
        $deleting = $this->featureBeingDeleted();

        return view('livewire.admin.feature-groups.edit', [
            'featureGroup' => $group,
            'features' => $group?->features()->withCount('products')->get() ?? collect(),
            'deletingLabel' => $deleting === null ? null : (string) $deleting->name,
        ])->title($group === null
            ? __('admin.feature_groups.create_title')
            : __('admin.feature_groups.edit_title', ['name' => $group->name]));
    }

    protected function featureGroup(): ?FeatureGroup
    {
        return $this->featureGroupId === null ? null : FeatureGroup::query()->findOrFail($this->featureGroupId);
    }

    protected function requireGroup(): FeatureGroup
    {
        $group = $this->featureGroup();

        abort_if($group === null, 404);

        return $group;
    }

    protected function featureBeingDeleted(): ?Feature
    {
        if ($this->confirmingFeatureDeleteId === null || $this->featureGroupId === null) {
            return null;
        }

        return Feature::query()
            ->where('feature_group_id', $this->featureGroupId)
            ->find($this->confirmingFeatureDeleteId);
    }
}
