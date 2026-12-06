<div
    x-data="{
        port: null,
        connected: false,
        baudRate: '9600',
        statusMessage: 'اختر السرعة واضغط لربط قارئ الهوية (COM7)',
        bytesReceived: 0,
        debugText: '',
        rawBuffer: [],
        readTimer: null,

        async connect() {
            if (!('serial' in navigator)) {
                this.statusMessage = 'المتصفح لا يدعم Web Serial، استخدم Chrome أو Edge.';
                return;
            }

            try {
                this.port = await navigator.serial.requestPort();
                await this.port.open({ baudRate: parseInt(this.baudRate) });
                await this.port.setSignals({ dataTerminalReady: true, requestToSend: true });

                this.connected = true;
                this.bytesReceived = 0;
                this.statusMessage = 'متصل على سرعة ' + this.baudRate + ' — امسح الهوية الآن...';
                this.readLoop();
            } catch (err) {
                this.statusMessage = 'فشل الربط: ' + err.message;
                console.error(err);
            }
        },

        async readLoop() {
            const reader = this.port.readable.getReader();
            try {
                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    if (value && value.length > 0) {
                        this.bytesReceived += value.length;
                        this.rawBuffer.push(...value);

                        clearTimeout(this.readTimer);
                        this.readTimer = setTimeout(() => {
                            this.processScannedBytes();
                        }, 250);
                    }
                }
            } catch (err) {
                this.statusMessage = 'انقطع الاتصال: ' + err.message;
                this.connected = false;
            } finally {
                reader.releaseLock();
            }
        },

        processScannedBytes() {
            const bytes = new Uint8Array(this.rawBuffer);
            this.rawBuffer = [];

            const decoder = new TextDecoder('windows-1256');
            const text = decoder.decode(bytes).trim();
            this.debugText = text;
            console.log('Scanned ID Raw Text:', text);

            let parts = [];
            if (text.includes('#')) {
                parts = text.split('#');
            } else if (text.includes('*')) {
                parts = text.split('*');
            } else if (text.includes('\n')) {
                parts = text.split(/\r?\n/);
            }

            parts = parts.map(p => p.trim()).filter(p => p.length > 0);

            if (parts.length >= 6) {
                $wire.set('data.first_name', parts[0] ?? '');
                $wire.set('data.last_name', parts[1] ?? '');
                $wire.set('data.father_name', parts[2] ?? '');
                $wire.set('data.mother_name', parts[3] ?? '');
                $wire.set('data.address', parts[4] ?? '');
                $wire.set('data.national_id', parts[5] ?? '');
                this.statusMessage = '✅ تم تعبئة بيانات الزائر بنجاح';
            } else {
                this.statusMessage = 'وصلت بيانات لكن لم تتعرف على الفواصل — انظر النص أدناه.';
            }
        }
    }"
    class="space-y-3 p-4 rounded-xl border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-900"
>
    <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span
                class="w-3 h-3 rounded-full"
                :class="connected ? 'bg-green-500 animate-pulse' : 'bg-amber-500'"
            ></span>
            <span class="text-sm font-bold" x-text="statusMessage"></span>
        </div>

        <div class="flex items-center gap-2" x-show="!connected">
            <select
                x-model="baudRate"
                class="rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-sm"
            >
                <option value="9600">9600</option>
                <option value="115200">115200</option>
                <option value="38400">38400</option>
                <option value="19200">19200</option>
            </select>

            <x-filament::button
                type="button"
                x-on:click="connect()"
                icon="heroicon-o-qr-code"
                color="primary"
            >
                ربط القارئ (COM3)
            </x-filament::button>
        </div>
    </div>
{{-- 
    <div x-show="connected" class="text-xs text-gray-400">
        البايتات المستلمة: <strong x-text="bytesReceived"></strong>
    </div> --}}

    {{-- <div x-show="debugText" class="p-2 text-xs rounded bg-black/40 text-gray-200 font-mono break-all" dir="auto">
        <strong>النص المقروء:</strong> <span x-text="debugText"></span>
    </div> --}}
</div>