<x-layouts.page title="店舗情報登録" content-width="max-w-3xl">
    <x-ui.panel>

    <form
        id="createForm"
        method="POST"
        action="{{ route('restaurants.store') }}"
        enctype="multipart/form-data" class="grid gap-5 sm:grid-cols-2">
        @csrf

        <!-- 店舗名 -->
        <div class="sm:col-span-2">
            <x-ui.input id="name" name="name" label="店舗名" type="text" maxlength="150"
            :value="old('name')" :error="$errors->first('name')" required />
        </div>

        <!-- 住所 -->
        <div class="sm:col-span-2">
            <x-ui.input id="address" name="address" label="住所" type="text" maxlength="255"
            :value="old('address')" :error="$errors->first('address')" required />
        </div>

        <!-- 電話番号 -->
        <x-ui.input id="phone_number" name="phone_number" label="電話番号" type="tel" maxlength="20"
            :value="old('phone_number')" :error="$errors->first('phone_number')" />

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

            <!-- Laravelに送信する値 -->
            <input
                type="hidden"
                id="closed_days"
                name="closed_days"
                value="{{ old('closed_days') }}">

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
                    value="{{ old('price_min') }}"
                    min="0" max="4294967295">

                <span>～</span>

                <label for="price_max">￥</label>
                <input
                    type="number"
                    id="price_max"
                    aria-label="最高価格"
                    class="min-h-11 w-full min-w-0 rounded-md border border-stone-400 bg-white px-2 text-base focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-amber-800"
                    name="price_max"
                    value="{{ old('price_max') }}"
                    min="0" max="4294967295">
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

            <!-- ジャンル選択ボタン -->
            <div>
                <x-ui.button id="open-genre-list" variant="secondary" onclick="toggleGenreList()">ジャンルを選択</x-ui.button>
            </div>
            <!-- ジャンル一覧 -->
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

            <!-- Laravelに送信する値 -->
            @for ($i = 1; $i <= 5; $i++)
                <input
                type="hidden"
                id="genre_id_{{ $i }}"
                name="genre_id_{{ $i }}"
                value="{{ old('genre_id_' . $i) }}">

                @error('genre_id_' . $i)
                <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
                @enderror
                @endfor

                <p id="genreError" class="mt-1 text-sm text-red-800" aria-live="polite"></p>
        </div>

        <!-- 店舗写真 -->
        <div class="min-w-0 space-y-2">
            <label class="block text-sm font-semibold text-stone-800">店舗写真</label>

            <div id="storeFileList"></div>

            <x-ui.button variant="secondary" onclick="openPhotoDialog('store')">ファイルを選択</x-ui.button>

            <!-- 実際に送信する入力欄 -->
            <input
                type="file"
                id="store_image"
                name="store_image"
                accept="image/jpeg,image/png,image/webp"
                hidden>

            <!-- 写真選択用 -->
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

            <div id="foodFileList"></div>

            <x-ui.button variant="secondary" onclick="openPhotoDialog('food')">ファイルを選択</x-ui.button>

            <!-- 実際に送信する入力欄 -->
            <input
                type="file"
                id="food_images"
                name="food_images[]"
                accept="image/jpeg,image/png,image/webp"
                multiple
                hidden>

            <!-- 写真選択用 -->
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

        <!-- 登録・キャンセルボタン -->
        <div class="flex flex-wrap justify-between gap-3 border-t border-stone-200 pt-4 sm:col-span-2">
            <x-ui.button variant="secondary" :href="route('home')">キャンセル</x-ui.button>
            <x-ui.button id="open-create-confirmation" type="submit" aria-haspopup="dialog">登録</x-ui.button>
        </div>

        <x-ui.confirm-dialog id="create-confirmation" title="店舗情報の登録" heading-id="create-confirmation-title"
            close-action="document.getElementById('create-confirmation').close()">
            <p>この店舗情報を登録します。よろしいですか？</p>
            <div class="flex flex-wrap justify-end gap-2 border-t border-stone-200 pt-3">
                <x-ui.button variant="secondary" onclick="document.getElementById('create-confirmation').close()" autofocus>
                    キャンセル
                </x-ui.button>
                <x-ui.button id="confirm-create" type="submit">登録する</x-ui.button>
            </div>
        </x-ui.confirm-dialog>

        <!-- 写真確認ポップアップ -->
        <x-ui.confirm-dialog id="photoModal" title="写真" heading-id="modalTitle" close-action="closePhotoDialog()">
            <!-- 写真プレビュー -->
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

        // 確定済みの写真
        let storeFile = null;
        let foodFiles = [];

        // ポップアップ内で選択中の写真
        let pendingStore = null;
        let pendingFood = [];

        let currentType = null;
        let previewUrls = [];
        let photoSelectionSeq = 0;

        // 写真選択画面を開く
        function openPhotoDialog(type) {
            photoSelectionSeq++;
            cancelRestaurantPhotoPreparation();
            showRestaurantPhotoError();
            currentType = type;

            // 料理写真が5枚登録済みなら追加できない
            if (type === 'food' && foodFiles.length >= 5) {
                showRestaurantPhotoError('料理写真は最大5枚までです。');
                return;
            }

            document.getElementById('modalTitle').textContent =
                type === 'store' ? '店舗写真' : '料理写真';

            // 選択中の写真を初期化
            if (type === 'store') {
                pendingStore = storeFile;
            } else {
                pendingFood = null;
            }

            // 写真選択画面を開く
            reselectPhoto();
        }

        // ファイルを選択する
        function reselectPhoto() {
            const picker = currentType === 'store' ?
                storePicker :
                foodPicker;

            // 同じファイルを再選択できるようにする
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

        // 写真プレビューを表示
        function showPreview() {
            clearPreviewUrls();

            const previewImage = document.getElementById('previewImage');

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

                // 最大5枚まで追加
                if (foodFiles.length >= 5) {
                    showRestaurantPhotoError('料理写真は最大5枚までです。');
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

            if (!storeFile) return;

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

        // ポップアップを閉じる（未確定の変更は破棄）
        function closePhotoDialog() {
            closeModal();
        }

        // ポップアップを閉じる共通処理
        function closeModal() {
            photoSelectionSeq++;
            cancelRestaurantPhotoPreparation();
            showRestaurantPhotoError();
            document.getElementById('photoModal').close();

            clearPreviewUrls();

            document.getElementById('previewImage').removeAttribute('src');

            pendingStore = null;
            pendingFood = [];
            currentType = null;
        }

        // プレビュー画像のURLを解放
        function clearPreviewUrls() {
            previewUrls.forEach(url => {
                URL.revokeObjectURL(url);
            });

            previewUrls = [];
        }

        // 最初の表示
        renderStoreFile();
        renderFoodFiles();

        // 選択中のジャンル
        let selectedGenreIds = [];

        // ジャンル一覧の開閉
        function toggleGenreList() {
            document.getElementById('genreList')
                .classList.toggle('hidden');
            document.getElementById('genreList').classList.toggle('flex');
        }

        // ジャンルの選択・解除
        function toggleGenre(button) {
            const id = button.dataset.id;

            if (selectedGenreIds.includes(id)) {
                // 選択解除
                selectedGenreIds = selectedGenreIds.filter(
                    genreId => genreId !== id
                );

                button.classList.remove('selected');

            } else {
                // 最大5つまで
                if (selectedGenreIds.length >= 5) {
                    alert('ジャンルは最大5つまで選択できます。');
                    return;
                }

                selectedGenreIds.push(id);
                button.classList.add('selected');
            }

            updateSelectedGenres();
        }

        // 選択内容を送信欄に反映
        function updateSelectedGenres() {

            // Laravelに送信する値
            for (let i = 1; i <= 5; i++) {
                document.getElementById(
                    `genre_id_${i}`
                ).value = selectedGenreIds[i - 1] || '';
            }

            document.getElementById('genreError').textContent = '';
        }

        // 前回入力したジャンルを復元
        function initializeGenres() {
            for (let i = 1; i <= 5; i++) {
                const id = document.getElementById(`genre_id_${i}`).value;

                if (id && !selectedGenreIds.includes(id)) {
                    selectedGenreIds.push(id);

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

        const createForm = document.getElementById('createForm');
        const createConfirmation = document.getElementById('create-confirmation');
        const confirmCreate = document.getElementById('confirm-create');

        createForm.addEventListener('submit', (event) => {
            // 空白のみの必須欄は、サーバー側と同様に未入力として扱う。
            for (const id of ['name', 'address']) {
                const field = document.getElementById(id);
                if (field.value.trim() === '') {
                    event.preventDefault();
                    createConfirmation.close();
                    field.setCustomValidity('空白以外の文字を入力してください。');
                    field.reportValidity();
                    return;
                }
            }

            if (selectedGenreIds.length === 0 || selectedGenreIds.length > 5) {
                event.preventDefault();
                document.getElementById('genreError').textContent =
                    'ジャンルを1〜5件選択してください。';
                document.getElementById('open-genre-list').focus();
                return;
            }

            if (event.submitter === confirmCreate && createConfirmation.open) {
                confirmCreate.disabled = true;
                return;
            }

            event.preventDefault();
            createConfirmation.showModal();
        });

        for (const id of ['name', 'address']) {
            const field = document.getElementById(id);
            field.addEventListener('input', () => field.setCustomValidity(''));
        }

        // 選択中の店休日
        let selectedClosedDays = [];

        // 店休日の選択・解除
        function toggleClosedDay(button) {
            const day = button.dataset.day;

            if (selectedClosedDays.includes(day)) {
                // 選択解除
                selectedClosedDays = selectedClosedDays.filter(
                    selectedDay => selectedDay !== day
                );

                button.classList.remove('selected');

            } else {
                // 選択
                selectedClosedDays.push(day);
                button.classList.add('selected');
            }

            updateClosedDays();
        }

        // 選択内容を送信欄に反映
        function updateClosedDays() {
            document.getElementById('closed_days').value =
                selectedClosedDays.join('、');
        }

        // 前回入力した店休日を復元
        function initializeClosedDays() {
            const oldValue = document.getElementById('closed_days').value;

            if (oldValue) {
                selectedClosedDays = oldValue.split('、');
            }

            document.querySelectorAll('.closed-day-button').forEach(button => {
                if (selectedClosedDays.includes(button.dataset.day)) {
                    button.classList.add('selected');
                }
            });
        }

        // 価格帯の入力チェック
        const priceMin = document.getElementById('price_min');
        const priceMax = document.getElementById('price_max');

        function updatePriceBounds() {
            priceMax.min = priceMin.value || '0';
            priceMin.max = priceMax.value || '4294967295';
        }

        priceMin.addEventListener('input', updatePriceBounds);
        priceMax.addEventListener('input', updatePriceBounds);
        updatePriceBounds();
        initializeClosedDays();
        initializeGenres();
        </script>
    @endpush
</x-layouts.page>
