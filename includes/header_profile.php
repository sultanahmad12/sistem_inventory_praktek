<?php
$nama_user = $_SESSION['nama'] ?? 'User';
$username_user = $_SESSION['username'] ?? '';
?>
<div class="relative" id="profile-wrap">
    <button type="button" id="profile-btn" class="flex items-center gap-3 rounded-xl px-2 py-1.5 hover:bg-slate-100 transition-colors focus:outline-none focus:ring-2 focus:ring-indigo-500/30" aria-expanded="false" aria-haspopup="true">
        <span class="text-slate-600 text-sm font-medium hidden sm:inline"><?php echo htmlspecialchars($nama_user); ?></span>
        <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($nama_user); ?>&background=6366f1&color=fff&size=40" class="w-10 h-10 rounded-xl ring-2 ring-slate-100 cursor-pointer" alt="Profile">
        <i class="fas fa-chevron-down text-slate-400 text-xs"></i>
    </button>
    <div id="profile-dropdown" class="hidden absolute right-0 mt-2 w-56 rounded-xl shadow-xl border border-slate-200 bg-white py-2 z-50">
        <div class="px-4 py-3 border-b border-slate-100">
            <p class="text-sm font-semibold text-slate-800 truncate"><?php echo htmlspecialchars($nama_user); ?></p>
            <p class="text-xs text-slate-500 truncate">@<?php echo htmlspecialchars($username_user); ?></p>
        </div>
        <a href="profile.php" class="flex items-center gap-2 px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 transition-colors">
            <i class="fas fa-user w-5 text-indigo-500"></i>
            Data User
        </a>
        <a href="logout.php" class="flex items-center gap-2 px-4 py-2.5 text-sm text-rose-600 hover:bg-rose-50 transition-colors">
            <i class="fas fa-sign-out-alt w-5"></i>
            Keluar
        </a>
    </div>
</div>
<script>
(function(){
    var wrap = document.getElementById('profile-wrap');
    var btn = document.getElementById('profile-btn');
    var drop = document.getElementById('profile-dropdown');
    if (!btn || !drop) return;
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        drop.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', drop.classList.contains('hidden') ? 'false' : 'true');
    });
    document.addEventListener('click', function() {
        drop.classList.add('hidden');
        btn.setAttribute('aria-expanded', 'false');
    });
})();
</script>
