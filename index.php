<?php
require_once 'db.php';
// Professional fetch: only get what you need for the list to save memory
$posts = $pdo->query("SELECT id, title, excerpt, category, created_at FROM posts ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NEURAL_INK // V.2.0.4</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600&family=JetBrains+Mono:wght@300;500&display=swap" rel="stylesheet">
    <style>
        :root { --accent: #00f3ff; --bg: #030303; }
        body { 
            background-color: var(--bg); 
            color: #d4d4d8; 
            font-family: 'Inter', sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .mono { font-family: 'JetBrains Mono', monospace; }
        
        #canvas-container { position: fixed; inset: 0; z-index: 0; pointer-events: none; opacity: 0.6; }
        
        /* Subtle Grid Overlay - Pro touch for depth */
        body::before {
            content: "";
            position: fixed; inset: 0;
            background-image: linear-gradient(to right, #ffffff05 1px, transparent 1px), 
                              linear-gradient(to bottom, #ffffff05 1px, transparent 1px);
            background-size: 40px 40px;
            z-index: 1;
            pointer-events: none;
        }

        .post-card {
            border-bottom: 1px solid rgba(255,255,255,0.05);
            transition: background 0.2s ease, border-left 0.2s ease;
        }
        .post-card:hover { background: rgba(255,255,255,0.02); }
        .post-card.active { 
            background: rgba(0, 243, 255, 0.05); 
            border-left: 3px solid var(--accent);
        }

        #reader-panel { 
            transform: translateX(100%); 
            transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1);
            z-index: 50;
        }
        #reader-panel.open { transform: translateX(0); }

        /* Skeleton Animation */
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .4; } }
        .skeleton { animation: pulse 1.5s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
    </style>
</head>
<body class="h-screen flex flex-col overflow-hidden">
    <div id="canvas-container"></div>

    <header class="relative z-10 h-16 border-b border-white/10 flex justify-between items-center px-8 bg-black/40 backdrop-blur-xl">
        <div class="flex items-center gap-6">
            <span class="mono text-[11px] font-medium tracking-[0.4em] text-white uppercase">Neural_Ink // Archive</span>
            <div class="h-4 w-[1px] bg-white/10 hidden md:block"></div>
            <span class="mono text-[9px] text-zinc-500 hidden md:block uppercase tracking-widest">Build_v2.0.4 // Stable</span>
        </div>
        <nav class="flex items-center gap-8">
            <a href="admin/login.php" class="mono text-[10px] text-zinc-400 hover:text-[--accent] transition-colors tracking-widest uppercase">Admin_Gate</a>
        </nav>
    </header>

    <div class="relative z-10 flex-1 flex overflow-hidden">
        <aside class="w-full md:w-[400px] flex flex-col border-r border-white/10 bg-black/20">
            <div class="p-6 border-b border-white/10 bg-white/[0.02]">
                <div class="flex justify-between items-center mb-1">
                    <span class="mono text-[10px] text-zinc-500 uppercase">Directory</span>
                    <span class="mono text-[10px] text-[--accent]"><?= count($posts) ?> Nodes</span>
                </div>
            </div>
            
            <div class="flex-1 overflow-y-auto custom-scroll">
                <?php foreach($posts as $post): ?>
                <div class="post-card p-6 relative group cursor-pointer" id="node-<?= $post['id'] ?>" onclick="readNode(<?= $post['id'] ?>)">
                    <div class="flex items-center gap-3 mb-3">
                        <span class="mono text-[9px] text-[--accent] px-2 py-0.5 border border-[--accent]/30 rounded uppercase bg-[--accent]/5">
                            <?= $post['category'] ?>
                        </span>
                        <span class="mono text-[9px] text-zinc-600"><?= date('M.d.Y', strtotime($post['created_at'])) ?></span>
                    </div>
                    <h2 class="text-lg font-semibold text-white group-hover:text-[--accent] transition-colors leading-snug mb-2">
                        <?= htmlspecialchars($post['title']) ?>
                    </h2>
                    <p class="text-xs text-zinc-500 line-clamp-2 leading-relaxed italic">
                        <?= htmlspecialchars($post['excerpt']) ?>
                    </p>
                </div>
                <?php endforeach; ?>
            </div>
        </aside>

        <main id="reader-panel" class="fixed inset-y-0 right-0 w-full md:w-[calc(100%-400px)] flex flex-col bg-[#050505] shadow-2xl">
            <div class="h-16 border-b border-white/10 flex items-center justify-between px-8 bg-black/40">
                <button onclick="closeReader()" class="mono text-[10px] text-zinc-500 hover:text-white transition-colors uppercase tracking-widest flex items-center gap-2">
                    <span class="text-lg">←</span> Return_to_List
                </button>
                <div id="reader-meta" class="mono text-[9px] text-zinc-600 hidden md:block"></div>
            </div>
            
            <div id="reader-content" class="flex-1 overflow-y-auto bg-transparent custom-scroll">
                <div class="h-full flex items-center justify-center text-zinc-800 mono text-xs tracking-[0.5em] uppercase">
                    Idle_Standby // Select_Node
                </div>
            </div>
        </main>
    </div>

    <script>
        // High-level state management
        let currentActiveId = null;

        async function readNode(id) {
            if (currentActiveId) document.getElementById(`node-${currentActiveId}`)?.classList.remove('active');
            
            const panel = document.getElementById('reader-panel');
            const content = document.getElementById('reader-content');
            const meta = document.getElementById('reader-meta');
            const nodeEl = document.getElementById(`node-${id}`);
            
            currentActiveId = id;
            nodeEl.classList.add('active');
            panel.classList.add('open');
            
            // Pro skeleton loader
            content.innerHTML = `
                <div class="max-w-3xl mx-auto p-12 md:p-24 space-y-8">
                    <div class="h-4 w-24 bg-white/5 skeleton rounded"></div>
                    <div class="h-12 w-full bg-white/5 skeleton rounded"></div>
                    <div class="h-64 w-full bg-white/5 skeleton rounded"></div>
                    <div class="space-y-4 pt-8">
                        <div class="h-4 w-full bg-white/5 skeleton rounded"></div>
                        <div class="h-4 w-full bg-white/5 skeleton rounded"></div>
                        <div class="h-4 w-2/3 bg-white/5 skeleton rounded"></div>
                    </div>
                </div>
            `;

            try {
                const res = await fetch(`get_post.php?id=${id}`);
                const data = await res.json();
                
                meta.innerText = `HASH: ${btoa(data.id).substring(0, 8)} // DATA_LOAD_OK`;
                
                content.innerHTML = `
                    <article class="max-w-3xl mx-auto p-12 md:p-24 animate-in fade-in duration-700">
                        <div class="mono text-[11px] text-[--accent] mb-6 flex items-center gap-2 uppercase tracking-[0.2em]">
                            <span class="w-1 h-1 bg-[--accent] rounded-full"></span>
                            ${data.category}
                        </div>
                        
                        <h1 class="text-4xl md:text-6xl font-bold text-white mb-10 tracking-tight leading-tight">
                            ${data.title}
                        </h1>

                        ${data.image_path ? `
                            <div class="relative group mb-12">
                                <div class="absolute -inset-1 bg-gradient-to-r from-[--accent] to-blue-600 rounded-2xl blur opacity-10 group-hover:opacity-20 transition duration-1000"></div>
                                <img src="uploads/${data.image_path}" class="relative w-full rounded-xl border border-white/10 grayscale hover:grayscale-0 transition-all duration-700">
                            </div>
                        ` : ''}

                        <div class="prose prose-invert prose-cyan max-w-none text-zinc-400 leading-relaxed text-lg space-y-6">
                            ${data.content}
                        </div>
                        
                        <footer class="mt-20 pt-10 border-t border-white/5 mono text-[10px] text-zinc-600 uppercase flex justify-between">
                            <span>Node_Origin: Local_Host</span>
                            <span>Timestamp: ${data.created_at}</span>
                        </footer>
                    </article>
                `;
            } catch (err) {
                content.innerHTML = `<div class="p-24 mono text-red-500">CRITICAL_ERROR: Could_Not_Retrieve_Node_Data</div>`;
            }
        }

        function closeReader() {
            document.getElementById('reader-panel').classList.remove('open');
            if (currentActiveId) document.getElementById(`node-${currentActiveId}`)?.classList.remove('active');
        }

        // Close on ESC
        window.addEventListener('keydown', (e) => { if(e.key === "Escape") closeReader(); });

        // Background Logic (Throttled for Performance)
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(75, window.innerWidth/window.innerHeight, 0.1, 1000);
        const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true });
        renderer.setSize(window.innerWidth, window.innerHeight);
        renderer.setPixelRatio(window.devicePixelRatio);
        document.getElementById('canvas-container').appendChild(renderer.domElement);
        
        const geometry = new THREE.BufferGeometry();
        const verts = [];
        for (let i=0; i<1500; i++) verts.push(THREE.MathUtils.randFloatSpread(2000), THREE.MathUtils.randFloatSpread(2000), THREE.MathUtils.randFloatSpread(2000));
        geometry.setAttribute('position', new THREE.Float32BufferAttribute(verts, 3));
        const stars = new THREE.Points(geometry, new THREE.PointsMaterial({color: 0x00f3ff, size: 0.8, transparent: true, opacity: 0.3}));
        scene.add(stars); camera.position.z = 1000;

        function animate() {
            requestAnimationFrame(animate);
            stars.rotation.y += 0.00015;
            renderer.render(scene, camera);
        }
        animate();

        // Handle window resize
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        });
    </script>
</body>
</html>