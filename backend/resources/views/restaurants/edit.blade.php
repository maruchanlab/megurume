<x-layouts.page title="店舗情報編集・削除" content-width="max-w-3xl">
    <x-ui.panel>

    @if ($errors->any())
        <x-ui.alert tone="error" class="mb-4">
            <span class="block font-semibold">入力内容を確認してください。</span>
            @foreach ($errors->all() as $error)
                <span class="block">{{ $error }}</span>
            @endforeach
        </x-ui.alert>
    @endif

    <form
        id="editForm"
        method="POST"
        action="{{ route('restaurants.update', $restaurant) }}"
        enctype="multipart/form-data" class="grid gap-5 sm:grid-cols-2">
        @csrf
        @method('PUT')

        <!-- 店舗名 -->
        <div class="sm:col-span-2">
            <x-ui.input id="name" name="name" label="店舗名" type="text" maxlength="150"
            :value="old('name', $restaurant->name)" :error="$errors->first('name')" required />
        </div>

        <!-- 住所 -->
        <div class="sm:col-span-2">
            <x-ui.input id="address" name="address" label="住所" type="text" maxlength="255"
            :value="old('address', $restaurant->address)" :error="$errors->first('address')" required />
        </div>

        <!-- 電話番号 -->
        <x-ui.input id="phone_number" name="phone_number" label="電話番号" type="tel" maxlength="20"
            :value="old('phone_number', $restaurant->phone_number)" :error="$errors->first('phone_number')" />

        <!-- 店休日 -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">店休日</label>

            <div class="mt-2 grid max-w-xs grid-cols-7 gap-1 sm:gap-2">
                @foreach (['月', '火', '水', '木', '金', '土', '日'] as $day)
                <button
                    type="button"
                    class="closed-day-button min-h-11 min-w-0 cursor-pointer rounded-md border border-stone-400 bg-white text-sm font-semibold text-stone-800 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800 [&.selected]:border-amber-700 [&.selected]:bg-amber-50 [&.selected]:text-amber-950"
                    data-day="{{ $day }}"
                    onclick="toggleClosedDay(this)">
                    {{ $day }}
                </button>
                @endforeach
            </div>

            <input
                type="hidden"
                id="closed_days"
                name="closed_days"
                value="{{ old('closed_days', $restaurant->closed_days) }}">

            @error('closed_days')
            <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <!-- 価格帯 -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">価格帯</label>

            <div class="grid max-w-sm grid-cols-[auto_minmax(0,1fr)_auto_auto_minmax(0,1fr)] items-center gap-1 sm:gap-2">
                <label for="price_min">￥</label>
                <input
                    type="number"
                    id="price_min"
                    aria-label="最低価格"
                    class="min-h-11 w-full min-w-0 rounded-md border border-stone-400 bg-white px-2 text-base focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                    name="price_min"
                    value="{{ old('price_min', $restaurant->price_min) }}"
                    min="0">

                <span>～</span>

                <label for="price_max">￥</label>
                <input
                    type="number"
                    id="price_max"
                    aria-label="最高価格"
                    class="min-h-11 w-full min-w-0 rounded-md border border-stone-400 bg-white px-2 text-base focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                    name="price_max"
                    value="{{ old('price_max', $restaurant->price_max) }}"
                    min="0">
            </div>

            @error('price_min')
            <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror

            @error('price_max')
            <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <!-- ジャンル -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">
                ジャンル<span class="ml-1 text-red-800">*</span>
            </label>

            <div>
                <x-ui.button variant="secondary" onclick="toggleGenreList()">ジャンルを選択</x-ui.button>
            </div>

            <div id="genreList" class="hidden flex-wrap gap-2 rounded-md border border-stone-200 bg-stone-50 p-3">
                @foreach ($genres as $genre)
                <button
                    type="button"
                    class="genre-option px-3 py-2 min-h-11 min-w-0 cursor-pointer rounded-md border border-stone-400 bg-white text-sm font-semibold text-stone-800 hover:bg-stone-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800 [&.selected]:border-amber-700 [&.selected]:bg-amber-50 [&.selected]:text-amber-950"
                    data-id="{{ $genre->id }}"
                    data-name="{{ $genre->name }}"
                    onclick="toggleGenre(this)">
                    {{ $genre->name }}
                </button>
                @endforeach
            </div>

            @for ($i = 1; $i <= 5; $i++)
                <input
                type="hidden"
                id="genre_id_{{ $i }}"
                name="genre_id_{{ $i }}"
                value="{{ old('genre_id_' . $i, $restaurant->{'genre_id_' . $i}) }}">

                @error('genre_id_' . $i)
                <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
                @endfor

                <p id="genreError" class="mt-1 text-sm text-red-800" aria-live="polite"></p>
        </div>

        <!-- 健康ランチ手当 -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">健康ランチ手当対象</label>

            @if ($isAdmin)
            <div class="flex flex-wrap items-center gap-4 [&_label]:inline-flex [&_label]:items-center [&_label]:gap-2 [&_input]:accent-stone-800">
                <label>
                    <input
                        type="radio"
                        name="is_healthy_lunch_eligible"
                        value="1"
                        {{ (string) old(
                            'is_healthy_lunch_eligible',
                            (int) $restaurant->is_healthy_lunch_eligible
                        ) === '1' ? 'checked' : '' }}>
                    対象
                </label>

                <label>
                    <input
                        type="radio"
                        name="is_healthy_lunch_eligible"
                        value="0"
                        {{ (string) old(
                            'is_healthy_lunch_eligible',
                            (int) $restaurant->is_healthy_lunch_eligible
                        ) === '0' ? 'checked' : '' }}>
                    対象外
                </label>
            </div>
            @else
            <p>
                {{ $restaurant->is_healthy_lunch_eligible
                    ? '対象'
                    : '対象外' }}
            </p>
            <p>この項目は管理者のみ変更できます。</p>
            @endif
        </div>

        <!-- 店舗写真 -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">店舗写真</label>

            @if ($restaurant->store_image)
            <div class="flex flex-wrap gap-3">
                <div class="existing-image-item relative inline-flex [&>img]:h-24 [&>img]:w-32 [&>img]:rounded-md [&>img]:object-cover">
                    <img
                        src="{{ asset('storage/' . $restaurant->store_image) }}"
                        alt="現在の店舗写真">

                    <button
                        type="button"
                        class="absolute right-1 top-1 grid size-9 cursor-pointer place-items-center rounded-md bg-red-800 text-white hover:bg-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800"
                        onclick="removeExistingImage(this)">
                        ×
                    </button>

                    <input
                        type="checkbox"
                        name="remove_store_image"
                        value="1"
                        hidden
                        {{ old('remove_store_image') ? 'checked' : '' }}>
                </div>
            </div>
            @endif

            <p>新しい写真を選択すると差し替えられます。</p>

            <div id="storeFileList"></div>

            <x-ui.button variant="secondary" onclick="openPhotoDialog('store')">ファイルを選択</x-ui.button>

            <input
                type="file"
                id="store_image"
                name="store_image"
                accept="image/jpeg,image/png,image/webp"
                hidden>

            <input
                type="file"
                id="store_picker"
                accept="image/jpeg,image/png,image/webp"
                hidden>

            <p class="mt-1 text-sm text-stone-600">JPEG・PNG・WebP（大きい写真は自動で圧縮されます／1枚5 MiBまで）</p>
            <p id="restaurant-photo-status" data-restaurant-photo-status role="status" class="mt-1 text-sm text-stone-600" hidden></p>
            <p id="restaurant-photo-error" data-restaurant-photo-error role="alert" class="mt-2 text-sm text-red-800" hidden></p>
            @error('store_image')
            <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <!-- 料理写真 -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">料理写真（最大5枚）</label>

            <div class="flex flex-wrap gap-3">
                @for ($i = 1; $i <= 5; $i++)
                    @php
                    $column='food_image_' . $i;
                    $image=$restaurant->$column;
                    @endphp

                    @if ($image)
                    <div class="existing-image-item relative inline-flex [&>img]:h-24 [&>img]:w-32 [&>img]:rounded-md [&>img]:object-cover">
                        <img
                            src="{{ asset('storage/' . $image) }}"
                            alt="料理写真{{ $i }}">

                        <button
                            type="button"
                            class="absolute right-1 top-1 grid size-9 cursor-pointer place-items-center rounded-md bg-red-800 text-white hover:bg-red-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800"
                            onclick="removeExistingImage(this)">
                            ×
                        </button>

                        <input
                            type="checkbox"
                            class="existing-food-remove"
                            name="remove_food_images[]"
                            value="{{ $i }}"
                            hidden
                            {{ in_array(
                    (string) $i,
                    old('remove_food_images', [])
                ) ? 'checked' : '' }}
                            onchange="updateFoodPhotoCount()">
                    </div>
                    @endif
                    @endfor
            </div>

            <div id="foodFileList"></div>

            <p>追加する料理写真を選択してください。</p>

            <x-ui.button variant="secondary" onclick="openPhotoDialog('food')">ファイルを選択</x-ui.button>

            <input
                type="file"
                id="food_images"
                name="food_images[]"
                accept="image/jpeg,image/png,image/webp"
                multiple
                hidden>

            <input
                type="file"
                id="food_picker"
                accept="image/jpeg,image/png,image/webp"
                hidden>

            @error('food_images')
            <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror

            @error('food_images.*')
            <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror
        </div>


        <!-- 編集確認ポップアップ -->
        <x-ui.confirm-dialog id="editModal" title="店舗情報の編集" heading-id="editModalTitle" close-action="closeEditModal()">
            <p>この店舗情報を編集します。</p>

            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-3">
                <x-ui.button variant="secondary" onclick="closeEditModal()">
                    キャンセル
                </x-ui.button>

                <x-ui.button variant="primary" onclick="submitEditForm()">
                    編集する
                </x-ui.button>
            </div>
        </x-ui.confirm-dialog>

        <!-- 写真確認ポップアップ -->
        <x-ui.confirm-dialog id="photoModal" title="写真" heading-id="modalTitle" close-action="closePhotoDialog()">
            <p id="restaurant-photo-modal-status" data-restaurant-photo-status role="status" class="mt-2 text-sm text-stone-600" hidden></p>
            <p id="restaurant-photo-modal-error" data-restaurant-photo-error role="alert" class="mt-2 text-sm text-red-800" hidden></p>
            <div class="grid min-h-32 place-items-center rounded-md border border-stone-200 bg-stone-50 p-2 [&>img]:max-h-64 [&>img]:max-w-full [&>img]:object-contain">
                <img
                    id="previewImage"
                    src=""
                    alt="選択した写真">
            </div>

            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-3">
                <x-ui.button variant="secondary" onclick="reselectPhoto()">
                    再選択
                </x-ui.button>

                <x-ui.button variant="primary" onclick="confirmPhoto()">
                    登録
                </x-ui.button>
            </div>
        </x-ui.confirm-dialog>
    </form>

    <!-- 編集・キャンセル・削除ボタン -->
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 pt-4">

        <!-- 左側：キャンセル -->
        <x-ui.button variant="secondary" :href="route('home')">キャンセル</x-ui.button>

        <!-- 右側：編集・削除 -->
        <div class="flex flex-wrap items-center gap-3">
            <x-ui.button onclick="openEditModal()">編集</x-ui.button>

            <!-- 削除フォーム -->
            <form
                id="deleteForm"
                method="POST"
                action="{{ route('restaurants.destroy', $restaurant) }}">
                @csrf
                @method('DELETE')

                <x-ui.button variant="danger" onclick="openDeleteModal()">削除</x-ui.button>

                <!-- 削除確認ポップアップ -->
                <x-ui.confirm-dialog id="deleteModal" title="店舗情報の削除" heading-id="deleteModalTitle" close-action="closeDeleteModal()">
                    <p class="wrap-anywhere">「{{ $restaurant->name }}」の店舗情報を削除します。</p>

                    <div class="flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-3">
                        <x-ui.button variant="secondary" onclick="closeDeleteModal()">
                            キャンセル
                        </x-ui.button>

                        <x-ui.button type="submit" variant="danger">
                            削除する
                        </x-ui.button>
                    </div>
                </x-ui.confirm-dialog>
            </form>

        </div>
    </div>
    </x-ui.panel>

    @push('scripts')
        <script src="{{ asset('js/image-compressor.js') }}"></script>
        <script src="{{ asset('js/restaurant-photo-input.js') }}"></script>
        <script>
            document.getElementById('photoModal').addEventListener('cancel', (event) => {
                event.preventDefault();
                closePhotoDialog();
            });

            const storeInput = document.getElementById('store_image');
            const foodInput = document.getElementById('food_images');

            const storePicker = document.getElementById('store_picker');
            const foodPicker = document.getElementById('food_picker');

            let storeFile = null;
            let foodFiles = [];

            let pendingStore = null;
            let pendingFood = null;

            let currentType = null;
            let previewUrls = [];
            let photoSelectionSeq = 0;

            // 既存料理写真のうち残す枚数
            function remainingExistingFoodCount() {
                const total = document.querySelectorAll(
                    '.existing-food-remove'
                ).length;

                const removed = document.querySelectorAll(
                    '.existing-food-remove:checked'
                ).length;

                return total - removed;
            }

            // 料理写真の合計枚数を確認
            function updateFoodPhotoCount() {
                const total =
                    remainingExistingFoodCount() + foodFiles.length;

                if (total > 5) {
                    showRestaurantPhotoError('料理写真は合計5枚までです。');
                }
            }

            // 写真選択画面を開く
            function openPhotoDialog(type) {
                photoSelectionSeq++;
                cancelRestaurantPhotoPreparation();
                showRestaurantPhotoError();
                currentType = type;

                if (type === 'food') {
                    const total =
                        remainingExistingFoodCount() + foodFiles.length;

                    if (total >= 5) {
                        showRestaurantPhotoError('料理写真は合計5枚までです。');
                        return;
                    }

                    pendingFood = null;
                } else {
                    pendingStore = storeFile;
                }

                document.getElementById('modalTitle').textContent =
                    type === 'store' ? '店舗写真' : '料理写真';

                reselectPhoto();
            }

            // ファイルを選択
            function reselectPhoto() {
                const picker = currentType === 'store' ?
                    storePicker :
                    foodPicker;

                picker.value = '';

                picker.onchange = async function() {
                    if (this.files.length === 0) {
                        return;
                    }

                    const seq = ++photoSelectionSeq;
                    const selectedType = currentType;
                    const prepared = await prepareRestaurantPhoto(this.files[0]);
                    if (!prepared || seq !== photoSelectionSeq || selectedType !== currentType) {
                        return;
                    }

                    if (selectedType === 'store') {
                        pendingStore = prepared;
                    } else {
                        pendingFood = prepared;
                    }

                    showPreview();
                };

                picker.click();
            }

            // 写真プレビュー
            function showPreview() {
                clearPreviewUrls();

                const previewImage =
                    document.getElementById('previewImage');

                const file = currentType === 'store' ?
                    pendingStore :
                    pendingFood;

                if (!file) {
                    return;
                }

                const url = URL.createObjectURL(file);
                previewUrls.push(url);

                previewImage.src = url;

                document.getElementById('photoModal').showModal();
            }

            // 写真を確定
            function confirmPhoto() {
                if (currentType === 'store') {
                    if (!pendingStore) {
                        return;
                    }

                    storeFile = pendingStore;

                    syncStoreInput();
                    renderStoreFile();

                } else {
                    if (!pendingFood) {
                        return;
                    }

                    const total =
                        remainingExistingFoodCount() + foodFiles.length;

                    if (total >= 5) {
                        showRestaurantPhotoError('料理写真は合計5枚までです。');
                        return;
                    }

                    foodFiles.push(pendingFood);

                    syncFoodInput();
                    renderFoodFiles();
                }

                closeModal();
            }

            // 店舗写真を送信用入力欄に反映
            function syncStoreInput() {
                const data = new DataTransfer();

                if (storeFile) {
                    data.items.add(storeFile);
                }

                storeInput.files = data.files;
            }

            // 料理写真を送信用入力欄に反映
            function syncFoodInput() {
                const data = new DataTransfer();

                foodFiles.forEach(file => {
                    data.items.add(file);
                });

                foodInput.files = data.files;
            }

            // 店舗写真の表示
            function renderStoreFile() {
                const area = document.getElementById('storeFileList');
                area.innerHTML = '';

                if (!storeFile) {
                    return;
                }

                const item = createFileItem(storeFile.name, () => {
                    storeFile = null;

                    syncStoreInput();
                    renderStoreFile();
                });

                area.appendChild(item);
            }

            // 料理写真の表示
            function renderFoodFiles() {
                const area = document.getElementById('foodFileList');
                area.innerHTML = '';

                foodFiles.forEach((file, index) => {
                    const item = createFileItem(file.name, () => {
                        foodFiles.splice(index, 1);

                        syncFoodInput();
                        renderFoodFiles();
                    });

                    area.appendChild(item);
                });
            }

            // ファイル名と削除ボタンを作成
            function createFileItem(fileName, removeFunction) {
                const item = document.createElement('div');
                item.className = 'my-2 flex min-w-0 items-center gap-2';

                const name = document.createElement('input');
                name.type = 'text';
                name.value = fileName;
                name.readOnly = true;
                name.className = 'min-h-11 min-w-0 flex-1 rounded-md border border-stone-300 bg-stone-50 px-3 text-sm';

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.className = 'grid size-11 shrink-0 cursor-pointer place-items-center rounded-md border border-stone-300 bg-white font-semibold text-red-800 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800';
                remove.textContent = '×';
                remove.title = '写真を削除';

                remove.addEventListener('click', removeFunction);

                item.appendChild(name);
                item.appendChild(remove);

                return item;
            }

            // ポップアップを閉じる
            function closePhotoDialog() {
                closeModal();
            }

            function closeModal() {
                photoSelectionSeq++;
                cancelRestaurantPhotoPreparation();
                showRestaurantPhotoError();
                document.getElementById('photoModal').close();

                clearPreviewUrls();

                document.getElementById('previewImage').removeAttribute('src');

                pendingStore = null;
                pendingFood = null;
                currentType = null;
            }

            // プレビューURLを解放
            function clearPreviewUrls() {
                previewUrls.forEach(url => {
                    URL.revokeObjectURL(url);
                });

                previewUrls = [];
            }

            // 最初の表示
            renderStoreFile();
            renderFoodFiles();

            // ジャンル
            let selectedGenreIds = [];

            function toggleGenreList() {
                document.getElementById('genreList')
                    .classList.toggle('hidden');
                document.getElementById('genreList').classList.toggle('flex');
            }

            function toggleGenre(button) {
                const id = button.dataset.id;

                if (selectedGenreIds.includes(id)) {
                    selectedGenreIds = selectedGenreIds.filter(
                        genreId => genreId !== id
                    );

                    button.classList.remove('selected');

                } else {
                    if (selectedGenreIds.length >= 5) {
                        alert('ジャンルは最大5つまでです。');
                        return;
                    }

                    selectedGenreIds.push(id);
                    button.classList.add('selected');
                }

                updateSelectedGenres();
            }

            function updateSelectedGenres() {
                for (let i = 1; i <= 5; i++) {
                    document.getElementById(`genre_id_${i}`).value =
                        selectedGenreIds[i - 1] || '';
                }

                document.getElementById('genreError').textContent = '';
            }

            function initializeGenres() {
                for (let i = 1; i <= 5; i++) {
                    const id = document.getElementById(
                        `genre_id_${i}`
                    ).value;

                    if (id && !selectedGenreIds.includes(String(id))) {
                        selectedGenreIds.push(String(id));

                        const button = document.querySelector(
                            `.genre-option[data-id="${id}"]`
                        );

                        if (button) {
                            button.classList.add('selected');
                        }
                    }
                }

                updateSelectedGenres();
            }

            // 店休日
            let selectedClosedDays = [];

            function toggleClosedDay(button) {
                const day = button.dataset.day;

                if (selectedClosedDays.includes(day)) {
                    selectedClosedDays = selectedClosedDays.filter(
                        selectedDay => selectedDay !== day
                    );

                    button.classList.remove('selected');

                } else {
                    selectedClosedDays.push(day);
                    button.classList.add('selected');
                }

                updateClosedDays();
            }

            function updateClosedDays() {
                document.getElementById('closed_days').value =
                    selectedClosedDays.join('、');
            }

            function initializeClosedDays() {
                const oldValue =
                    document.getElementById('closed_days').value;

                if (oldValue) {
                    selectedClosedDays = oldValue.split('、').map(day => day.replace(/曜日$/, ''));
                }

                document.querySelectorAll(
                    '.closed-day-button'
                ).forEach(button => {
                    if (selectedClosedDays.includes(button.dataset.day)) {
                        button.classList.add('selected');
                    }
                });
            }

            // 編集確認
            function openEditModal() {
                if (selectedGenreIds.length === 0) {
                    document.getElementById('genreError').textContent =
                        'ジャンルを1つ以上選択してください。';
                    return;
                }

                const form = document.getElementById('editForm');

                if (!form.reportValidity()) {
                    return;
                }

                document.getElementById('editModal').showModal();
            }

            function closeEditModal() {
                document.getElementById('editModal').close();
            }

            function submitEditForm() {
                document.getElementById('editForm').submit();
            }

            // 削除確認
            function openDeleteModal() {
                document.getElementById('deleteModal').showModal();
            }

            function closeDeleteModal() {
                document.getElementById('deleteModal').close();
            }
            // 削除対象にした画像を画面上で非表示にする
            function toggleImageRemoval(checkbox) {
                const imageItem = checkbox.closest('.existing-image-item');

                if (!imageItem) {
                    return;
                }

                imageItem.style.display = checkbox.checked ? 'none' : '';
            }
            // 既存画像の削除指定
            function removeExistingImage(button) {
                const item = button.closest('.existing-image-item');

                if (!item) return;

                // 削除指定のチェックボックスをオンにする
                const checkbox = item.querySelector('input[type="checkbox"]');

                if (checkbox) {
                    checkbox.checked = true;
                    checkbox.dispatchEvent(new Event('change'));
                }

                // 画面から画像を非表示にする
                item.style.display = 'none';
            }
            // バリデーションエラーなどで再表示された場合の復元
            document.querySelectorAll(
                '.existing-image-item input[type="checkbox"]'
            ).forEach(checkbox => {
                toggleImageRemoval(checkbox);
            });
            // 価格帯の入力チェック
            const priceMin = document.getElementById('price_min');
            const priceMax = document.getElementById('price_max');

            // 下限の入力に合わせて上限の最小値を変更
            priceMin.addEventListener('input', function() {
                priceMax.min = priceMin.value || 0;
            });

            // 上限の入力に合わせて下限の最大値を変更
            priceMax.addEventListener('input', function() {
                priceMin.max = priceMax.value || '';
            });

            initializeClosedDays();
            updateClosedDays();
            initializeGenres();
        </script>
    @endpush
</x-layouts.page>
