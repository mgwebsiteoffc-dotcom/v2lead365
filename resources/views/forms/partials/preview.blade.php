<div>
    <template x-if="true">
        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-1" x-text="$refs?.titleInput?.value || 'Your Form Title'"></h3>
            <p class="text-sm text-gray-500 mb-4" x-text="$refs?.descInput?.value || 'Form description'"></p>

            <div class="space-y-3">
                <template x-for="field in fields" :key="field.id">
                    <div :class="field.width === 'half' ? 'inline-block w-[calc(50%-4px)] align-top mr-1' : 'block'">
                        <label class="block text-sm font-medium text-gray-700 mb-1">
                            <span x-text="field.label"></span>
                            <span x-show="field.required" class="text-red-500">*</span>
                        </label>

                        <template x-if="field.type === 'textarea'">
                            <textarea class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" rows="3"
                                      :placeholder="field.placeholder" disabled></textarea>
                        </template>

                        <template x-if="field.type === 'select'">
                            <select class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm" disabled>
                                <option value="">Select...</option>
                                <template x-for="opt in (field.options || [])" :key="opt">
                                    <option x-text="opt"></option>
                                </template>
                            </select>
                        </template>

                        <template x-if="field.type === 'radio'">
                            <div class="space-y-1">
                                <template x-for="opt in (field.options || [])" :key="opt">
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="radio" disabled class="text-blue-600">
                                        <span x-text="opt"></span>
                                    </label>
                                </template>
                            </div>
                        </template>

                        <template x-if="field.type === 'checkbox'">
                            <label class="flex items-center gap-2 text-sm">
                                <input type="checkbox" disabled class="rounded text-blue-600">
                                <span x-text="field.placeholder || field.label"></span>
                            </label>
                        </template>

                        <template x-if="!['textarea','select','radio','checkbox'].includes(field.type)">
                            <input :type="field.type === 'phone' ? 'tel' : (field.type === 'email' ? 'email' : (field.type === 'number' ? 'number' : (field.type === 'date' ? 'date' : 'text')))"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"
                                   :placeholder="field.placeholder" disabled>
                        </template>
                    </div>
                </template>
            </div>

            <button class="w-full mt-4 py-2.5 bg-blue-600 text-white rounded-lg font-medium text-sm" disabled>
                Submit
            </button>
            <p class="text-center text-xs text-gray-300 mt-2">Powered by Lead365</p>
        </div>
    </template>
</div>