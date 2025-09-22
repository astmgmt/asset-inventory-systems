<div class="superadmin-container">
    <h1 class="page-title main-title">Borrow Assets</h1>
   
    <!-- Success Message -->
    @if ($successMessage)
        <div class="success-message mb-4"
             x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => show = false, 3000)">
            {{ $successMessage }}
        </div>
    @endif
    <!-- Error Message -->
    @if ($errorMessage)
        <div class="error-message mb-4"
             x-data="{ show: true }"
             x-show="show"
             x-init="setTimeout(() => show = false, 3000)">
            {{ $errorMessage }}
        </div>
    @endif
    <!-- Search and Cart Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
        <div class="search-bar w-full md:w-1/3 relative">
            <input
                type="text"
                placeholder="Search by code, brand ..."
                wire:model.live.debounce.300ms="search"
                class="search-input w-full p-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
            @if($search)
                <button wire:click="clearSearch" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700">
                    &times;
                </button>
            @else
                <i class="fas fa-search absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
            @endif
        </div>
       
        <div class="cart-button-wrapper w-full flex justify-end mt-2 md:mt-0 md:w-auto mr-4">
            <button
                wire:click="$set('showCartModal', true)"
                class="cart-button relative flex items-center justify-center w-12 h-12 bg-indigo-600 text-white rounded-full shadow hover:bg-indigo-700 transition"
            >
                <i class="fas fa-shopping-cart text-xl"></i>
                @if(count($selectedAssets))
                    <span class="cart-badge absolute top-0 right-0 translate-x-1/2 -translate-y-1/2 bg-red-600 text-white text-xs font-semibold px-2 py-0.5 rounded-full shadow">
                        {{ array_sum(array_column($selectedAssets, 'quantity')) }}
                    </span>
                @endif
            </button>
        </div>
    </div>
    <!-- Assets Table -->
    <div class="overflow-x-auto">
        <table class="user-table">
            <thead>
                <tr>
                    <th>Asset Code</th>
                    <th>Brand</th>
                    <th>Model</th>
                    <th>Category</th>
                    <th>Condition</th>
                    <th class="actions-column">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    <tr>
                        <td data-label="Asset Code" class="text-center">{{ $asset->asset_code }}</td>
                        <td data-label="Brand" class="text-center">{{ $asset->name }}</td>
                        <td data-label="Model" class="text-center">{{ $asset->model_number }}</td>
                        <td data-label="Model" class="text-center">{{ $asset->category_name }}</td>
                        <td data-label="Condition" class="text-center">
                            @php
                                $conditionName = strtolower($asset->condition_name);
                                $conditionClass = match($conditionName) {
                                    'new' => 'bg-blue-100 text-blue-800',
                                    'borrowed' => 'bg-indigo-100 text-indigo-800',
                                    'available' => 'bg-green-100 text-green-800',
                                    'defective' => 'bg-red-100 text-red-800',
                                    'disposed' => 'bg-yellow-100 text-yellow-800',
                                    default => 'bg-gray-100 text-gray-800',
                                };
                                $displayCondition = ucfirst($conditionName);
                            @endphp
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-semibold {{ $conditionClass }} w-[80px] justify-center">
                                {{ $displayCondition }}
                            </span>
                        </td>
                        <td data-label="Actions" class="text-center">
                            <button
                                wire:click="addToCart({{ $asset->id }})"
                                class="borrow_icon bg-gray-200 dark:bg-gray-800 hover:bg-gray-300 dark:hover:bg-gray-700 text-indigo-600 dark:text-indigo-400 font-medium py-1 px-3 rounded-md shadow-sm transition-colors duration-200"
                                @disabled($asset->quantity < 1)
                                title="Borrow this asset"
                            >
                                <i class="fas fa-plus"></i>
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="no-software-row">No available assets found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
        <div class="mt-4 pagination-container">
            {{ $assets->links() }}
        </div>
    </div>
    <!-- Cart Modal -->
    @if($showCartModal)
        <div class="modal-backdrop">
            <div class="modal relative z-50" x-data x-on:click.away="$wire.set('showCartModal', false)">
                <div class="modal-header">
                    <h2 class="modal-title">Borrowing Cart</h2>
                    <button wire:click="$set('showCartModal', false)" class="modal-close">&times;</button>
                </div>
               
                <div class="modal-body relative">
                    @if(count($selectedAssets))
                        <div class="overflow-x-auto">
                            <table class="user-table">
                                <thead>
                                    <tr>
                                        <th class="w-12">
                                            <input
                                                type="checkbox"
                                                wire:click="toggleSelectAll"
                                                @if(count($selectedForBorrow) === count($selectedAssets)) checked @endif
                                                class="checkbox-success"
                                            >
                                        </th>
                                        <th>Asset</th>
                                        <th>Quantity</th>
                                        <th>Purpose</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($selectedAssets as $asset)
                                        <tr>
                                            <td class="text-center">
                                                <input
                                                    type="checkbox"
                                                    wire:model="selectedForBorrow"
                                                    value="{{ $asset['id'] }}"
                                                    class="checkbox-item"
                                                >
                                            </td>
                                            <td data-label="Asset" class="text-center">
                                                {{ $asset['name']}} {{$asset['model_number']}} ({{ $asset['code'] }})
                                            </td>
                                            <td data-label="Quantity" class="text-center">
                                                <input
                                                    type="number"
                                                    min="1"
                                                    max="1"
                                                    value="1"
                                                    readonly
                                                    wire:change="updateCartQuantity({{ $asset['id'] }}, $event.target.value)"
                                                    class="form-input w-20 text-center"
                                                >
                                            </td>
                                            <td data-label="Purpose" class="text-center relative">
                                                <div class="relative" x-data="{ inputId: 'purpose-input-{{ json_encode($asset['id']) }}' }">
                                                    <input
                                                        x-ref="input"
                                                        type="text"
                                                        placeholder="Search or enter purpose..."
                                                        wire:model.live.debounce.300ms="purposeSearch.{{ $asset['id'] }}"
                                                        wire:input="updatePurposeSearch({{ $asset['id'] }})"
                                                        wire:focus="updatePurposeSearch({{ $asset['id'] }})"
                                                        wire:updated="$dispatch('reposition-dropdown-{{ json_encode($asset['id']) }}')"
                                                        x-on:input.debounce.200ms="$dispatch('reposition-dropdown-{{ json_encode($asset['id']) }}')"
                                                        class="form-input w-full min-w-[150px] max-w-[300px]"
                                                        :id="inputId"
                                                        wire:key="input-{{ $asset['id'] }}"
                                                        autocomplete="off"
                                                        autocorrect="off"
                                                        autocapitalize="off"
                                                        spellcheck="false"
                                                    >
                                                </div>
                                            </td>
                                            <td data-label="Action" class="text-center">
                                                <button
                                                    wire:click="removeFromCart('{{ $asset['id'] }}')"
                                                    class="text-red-600 hover:text-red-800"
                                                >
                                                    &times;
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <!-- Dropdown Portal -->
                        @foreach($selectedAssets as $asset)
                            @if($showPurposeDropdown[$asset['id']])
                                <div
                                    wire:key="dropdown-{{ $asset['id'] }}"
                                    x-data="{
                                        positionDropdown() {
                                            try {
                                                const input = document.getElementById('purpose-input-{{ json_encode($asset['id']) }}');
                                                const modalBody = this.$el.closest('.modal-body');
                                                if (!input || !modalBody) {
                                                    console.warn('Input or modalBody not found for asset {{ json_encode($asset['id']) }}');
                                                    return;
                                                }
                                                const rect = input.getBoundingClientRect();
                                                const modalRect = modalBody.getBoundingClientRect();
                                                const tableContainer = modalBody.querySelector('.overflow-x-auto') || modalBody;
                                                const scrollLeft = tableContainer.scrollLeft || 0;
                                                const scrollTop = modalBody.scrollTop || 0;
                                                const position = {
                                                    top: rect.bottom - modalRect.top + scrollTop + 2,
                                                    left: rect.left - modalRect.left + scrollLeft,
                                                    width: input.offsetWidth
                                                };
                                                const maxLeft = modalRect.width - position.width;
                                                position.left = Math.max(0, Math.min(position.left, maxLeft));
                                                this.$el.style.top = `${position.top}px`;
                                                this.$el.style.left = `${position.left}px`;
                                                this.$el.style.width = `${position.width}px`;
                                            } catch (e) {
                                                console.error('Error positioning dropdown for {{ json_encode($asset['id']) }}:', e);
                                            }
                                        },
                                        debounce(func, wait) {
                                            let timeout;
                                            return function executedFunction(...args) {
                                                const later = () => {
                                                    clearTimeout(timeout);
                                                    func(...args);
                                                };
                                                clearTimeout(timeout);
                                                timeout = setTimeout(later, wait);
                                            };
                                        }
                                    }"
                                    x-init="setTimeout(() => positionDropdown(), 50);
                                        window.addEventListener('resize', debounce(positionDropdown, 50));
                                        window.addEventListener('scroll', debounce(positionDropdown, 50), true);
                                        document.addEventListener('reposition-dropdown-{{ json_encode($asset['id']) }}', debounce(() => setTimeout(positionDropdown, 50), 100));"
                                    x-on:click.away="$wire.closePurposeDropdown({{ $asset['id'] }})"
                                    class="absolute bg-white border border-gray-300 text-gray-700 rounded-md shadow-lg max-h-60 overflow-y-auto z-[1000]"
                                >
                                    @forelse($purposeSuggestions[$asset['id']] ?? [] as $purpose)
                                        <div
                                            wire:click="selectPurpose({{ $asset['id'] }}, '{{ $purpose }}')"
                                            class="px-4 py-2 hover:bg-gray-100 cursor-pointer"
                                        >
                                            {{ $purpose }}
                                        </div>
                                    @empty
                                        <div class="px-4 py-2 text-gray-500">No matching purposes found</div>
                                    @endforelse
                                    @if(!empty($purposeSearch[$asset['id']]) && !in_array($purposeSearch[$asset['id']], $purposeSuggestions[$asset['id']] ?? []))
                                        <div
                                            wire:click="addNewPurpose({{ $asset['id'] }}, '{{ $purposeSearch[$asset['id']] }}')"
                                            class="px-4 py-2 text-blue-500 hover:bg-blue-100 cursor-pointer"
                                        >
                                            Add "{{ $purposeSearch[$asset['id']] }}"
                                        </div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                        <!-- Remarks section -->
                        <div class="mt-6">
                            <label for="remarks" class="block text-sm font-medium text-gray-700 mb-1">Remarks (Optional)</label>
                            <textarea
                                id="remarks"
                                wire:model="remarks"
                                rows="3"
                                class="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                                placeholder="Add any remarks for the admin..."
                            ></textarea>
                        </div>
                    @else
                        <p class="text-center py-4">Your cart is empty</p>
                    @endif
                   
                    @if ($errorMessage)
                        <div class="error-message mt-4">
                            {{ $errorMessage }}
                        </div>
                    @endif
                </div>
               
                <div class="modal-footer">
                    @if(count($selectedAssets))
                        <button
                            class="btn btn-danger"
                            x-data
                            x-on:click="if(confirm('Are you sure you want to remove all items from the cart?')) { $wire.clearCart(); } else { return false; }"
                        >
                            Remove All
                        </button>
                    @endif
                    <div class="flex-1"></div>
                    <button
                        wire:click="borrow"
                        wire:loading.attr="disabled"
                        wire:loading.class="opacity-50 cursor-not-allowed"
                        class="btn btn-secondary btn-update flex items-center gap-2"
                    >
                        <span wire:loading.class.add="hidden">
                            <i class="fas fa-paper-plane"></i>
                            Submit Request
                        </span>
                        <span wire:loading.class.remove="hidden" class="hidden flex items-center gap-2">
                            <i class="fas fa-spinner fa-spin"></i>
                            Processing...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    @endif

    <style>
        .modal-backdrop {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 40;
        }

        .modal {
            position: relative;
            z-index: 50;
            max-height: 80vh;
            overflow: visible;
        }

        .modal-body {
            overflow-y: auto;
            overflow-x: visible;
            position: relative;
        }

        .user-table {
            width: 100%;
            border-collapse: collapse;
        }

        .user-table td {
            position: relative;
            padding: 8px;
        }

        .form-input {
            padding: 0.5rem;
            border: 1px solid #d1d5db;
            border-radius: 0.375rem;
            width: 100%;
            box-sizing: border-box;
            font-size: 0.875rem;
        }

        .form-input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.5);
        }

        .absolute[wire\\:key^="dropdown-"] {
            box-sizing: border-box;
            min-width: 100%;
            max-width: 100%;
            border-radius: 0.375rem;
            z-index: 1000;
        }

        .absolute[wire\\:key^="dropdown-"] > div {
            transition: background-color 0.2s ease;
        }
    </style>
</div>
<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('clear-message', () => {
            setTimeout(() => {
                @this.set('successMessage', '');
                @this.set('errorMessage', '');
            }, 3000);
        });
    });
</script>