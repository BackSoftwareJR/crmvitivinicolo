<!-- Modal per creare/modificare gruppo -->
<div id="groupModal" class="fixed inset-0 bg-black bg-opacity-50 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-xl shadow-xl max-w-lg w-full">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-xl font-semibold text-[#4a3a5a]" id="groupModalTitle">Nuovo Gruppo</h3>
                    <button onclick="closeGroupModal()" class="text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                
                <form id="groupForm" method="POST">
                    <input type="hidden" name="form_action" id="groupFormAction" value="create_group">
                    <input type="hidden" name="group_id" id="groupId" value="">
                    
                    <div class="space-y-4">
                        <!-- Nome gruppo -->
                        <div>
                            <label for="groupName" class="block text-sm font-medium text-gray-700 mb-2">Nome Gruppo *</label>
                            <input type="text" id="groupName" name="name" required
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                   placeholder="es. Collezionisti">
                        </div>
                        
                        <!-- Descrizione -->
                        <div>
                            <label for="groupDescription" class="block text-sm font-medium text-gray-700 mb-2">Descrizione</label>
                            <textarea id="groupDescription" name="description" rows="3"
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-[#C9A961] focus:border-transparent"
                                      placeholder="Descrizione del gruppo e dei suoi privilegi"></textarea>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <button type="button" onclick="closeGroupModal()" 
                                class="px-4 py-2 text-gray-600 bg-gray-100 rounded-lg hover:bg-gray-200 transition-colors">
                            Annulla
                        </button>
                        <button type="submit" 
                                class="px-4 py-2 bg-[#4a3a5a] text-white rounded-lg hover:bg-[#3a2a4a] transition-colors">
                            Salva Gruppo
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function showGroupModal(groupData = null) {
    const modal = document.getElementById('groupModal');
    const form = document.getElementById('groupForm');
    const title = document.getElementById('groupModalTitle');
    const actionInput = document.getElementById('groupFormAction');
    const groupIdInput = document.getElementById('groupId');
    
    if (groupData) {
        // Modifica gruppo esistente
        title.textContent = 'Modifica Gruppo';
        actionInput.value = 'update_group';
        groupIdInput.value = groupData.id;
        
        // Popola i campi
        document.getElementById('groupName').value = groupData.name || '';
        document.getElementById('groupDescription').value = groupData.description || '';
    } else {
        // Nuovo gruppo
        title.textContent = 'Nuovo Gruppo';
        actionInput.value = 'create_group';
        groupIdInput.value = '';
        form.reset();
    }
    
    modal.classList.remove('hidden');
}

function closeGroupModal() {
    document.getElementById('groupModal').classList.add('hidden');
}

// Chiudi modal cliccando fuori
document.getElementById('groupModal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeGroupModal();
    }
});
</script>
