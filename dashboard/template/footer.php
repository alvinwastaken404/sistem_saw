<footer class="w-full bg-white text-right p-4 bottom-0" >
                Ponpes Hamalatul Quran
            </footer>
        </div>
        
    </div>

    <script>
function confirmLogout(e){
    // show centered modal instead of native confirm
    if(e && e.preventDefault) e.preventDefault();
    var modal = document.getElementById('logoutModal');
    if(!modal) return false; // fallback
    modal.classList.remove('hidden');
    // focus confirm button for keyboard users
    var confirmBtn = modal.querySelector('.logout-confirm');
    if(confirmBtn) confirmBtn.focus();
    return false;
}
</script>

<!-- Logout modal (centered) -->
<div id="logoutModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-50">
    <div class="bg-white rounded-lg shadow-lg w-11/12 max-w-md mx-auto">
        <div class="p-6">
            <h3 class="text-lg font-semibold text-gray-800">Konfirmasi Logout</h3>
            <p class="mt-2 text-sm text-gray-600">Apakah Anda yakin ingin logout dari panel admin?</p>
        </div>
        <div class="px-6 pb-6 flex justify-end gap-3">
            <button type="button" class="logout-cancel bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-2 px-4 rounded" onclick="(function(){document.getElementById('logoutModal').classList.add('hidden');})();">Batal</button>
            <button type="button" class="logout-confirm bg-red-600 hover:bg-red-700 text-white font-semibold py-2 px-4 rounded" onclick="(function(){ window.location.href='../index.html'; })()">Logout</button>
        </div>
    </div>
</div>

<script>
// Close modal with Escape key
document.addEventListener('keydown', function(e){
    var modal = document.getElementById('logoutModal');
    if(!modal || modal.classList.contains('hidden')) return;
    if(e.key === 'Escape' || e.key === 'Esc'){
        modal.classList.add('hidden');
    }
});
</script>