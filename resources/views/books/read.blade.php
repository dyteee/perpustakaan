@extends('layouts.app') <!-- Atau layout yang sesuai, misal kita buat kosongan atau pakai layout user -->

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membaca: {{ $book->title }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Quicksand:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL,GRAD,opsz@400,1,0,24" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
      tailwind.config = {
        theme: {
          extend: {
            colors: {
                primary: "#002045",
                secondary: "#775a19",
                mint: "#E0F2F1",
                "sky-blue": "#E3F2FD",
                background: "#f9f9ff"
            },
            fontFamily: {
                kids: ["Quicksand", "sans-serif"]
            }
          }
        }
      }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <style>
        body { font-family: 'Quicksand', sans-serif; background-color: #f3f4f6; margin: 0; padding: 0; overflow: hidden; }
        #pdf-render { width: 100%; max-width: 800px; margin: 0 auto; display: block; box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); background-color: white; }
        .canvas-container { height: calc(100vh - 120px); overflow-y: auto; overflow-x: hidden; padding: 20px; display: flex; justify-content: center; align-items: flex-start; }
        /* Disable text selection and dragging */
        .no-select { user-select: none; -webkit-user-select: none; -moz-user-select: none; -ms-user-select: none; }
    </style>
</head>
<body class="no-select" oncontextmenu="return false;">

    <!-- Top Bar -->
    <div class="bg-primary shadow-md px-6 py-4 flex justify-between items-center z-50 relative">
        <div class="flex items-center gap-4">
            <a href="javascript:history.back()" class="text-white hover:text-gray-200 transition-colors flex items-center gap-1 font-kids font-bold">
                <span class="material-symbols-outlined">arrow_back</span> Kembali
            </a>
            <h1 class="text-lg font-bold font-kids text-white truncate max-w-md">{{ $book->title }}</h1>
        </div>
        <div class="flex items-center gap-4">
            <span class="text-sm font-semibold text-gray-500 bg-gray-100 px-3 py-1 rounded-full">
                Halaman <span id="page-num"></span> dari <span id="page-count"></span>
            </span>
        </div>
    </div>

    <!-- PDF Canvas Container -->
    <div class="canvas-container" id="canvas-container">
        <!-- Error message placeholder -->
        <div id="error-message" class="hidden flex-col items-center justify-center h-full text-red-500">
            <span class="material-symbols-outlined text-4xl mb-2">error</span>
            <p class="font-bold text-lg">Gagal memuat buku.</p>
        </div>
        
        <!-- Loading spinner -->
        <div id="loading-spinner" class="flex flex-col items-center justify-center h-full text-blue-500 mt-20">
            <span class="material-symbols-outlined animate-spin text-4xl mb-2">progress_activity</span>
            <p class="font-bold animate-pulse">Memuat halaman...</p>
        </div>

        <canvas id="pdf-render" class="hidden"></canvas>
    </div>

    <!-- Bottom Navigation Bar -->
    <div class="fixed bottom-0 left-0 w-full bg-white border-t border-gray-200 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] px-6 py-4 flex justify-center items-center gap-8 z-50">
        <button class="bg-sky-blue text-primary hover:bg-sky-blue/80 px-6 py-2 rounded-full font-bold font-kids flex items-center gap-2 transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed" id="prev-page">
            <span class="material-symbols-outlined">chevron_left</span> Sebelumnya
        </button>
        <button class="bg-primary text-white hover:bg-primary/90 px-6 py-2 rounded-full font-bold font-kids flex items-center gap-2 transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed" id="next-page">
            Selanjutnya <span class="material-symbols-outlined">chevron_right</span>
        </button>
    </div>

    <script>
        const url = '/storage/{{ $book->pdf_file }}';

        let pdfDoc = null,
            pageNum = 1,
            pageIsRendering = false,
            pageNumIsPending = null;

        const scale = 1.5,
              canvas = document.querySelector('#pdf-render'),
              ctx = canvas.getContext('2d'),
              container = document.querySelector('#canvas-container');

        // Set worker src
        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        // Render the page
        const renderPage = num => {
            pageIsRendering = true;

            // Get page
            pdfDoc.getPage(num).then(page => {
                // Determine scale to fit container width nicely if needed
                const viewport = page.getViewport({ scale });
                
                // Set dimensions
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                const renderCtx = {
                    canvasContext: ctx,
                    viewport: viewport
                };

                page.render(renderCtx).promise.then(() => {
                    pageIsRendering = false;
                    document.getElementById('loading-spinner').classList.add('hidden');
                    canvas.classList.remove('hidden');
                    
                    // Scroll back to top when page changes
                    container.scrollTop = 0;

                    if (pageNumIsPending !== null) {
                        renderPage(pageNumIsPending);
                        pageNumIsPending = null;
                    }
                });

                // Output current page
                document.querySelector('#page-num').textContent = num;
                
                // Update button states
                document.querySelector('#prev-page').disabled = (num <= 1);
                document.querySelector('#next-page').disabled = (num >= pdfDoc.numPages);
            });
        };

        // Check for pages rendering
        const queueRenderPage = num => {
            if (pageIsRendering) {
                pageNumIsPending = num;
            } else {
                canvas.classList.add('hidden');
                document.getElementById('loading-spinner').classList.remove('hidden');
                renderPage(num);
            }
        };

        // Show Prev Page
        const showPrevPage = () => {
            if (pageNum <= 1) {
                return;
            }
            pageNum--;
            queueRenderPage(pageNum);
        };

        // Show Next Page
        const showNextPage = () => {
            if (pageNum >= pdfDoc.numPages) {
                return;
            }
            pageNum++;
            queueRenderPage(pageNum);
        };

        // Get Document
        pdfjsLib.getDocument(url).promise.then(pdfDoc_ => {
            pdfDoc = pdfDoc_;
            document.querySelector('#page-count').textContent = pdfDoc.numPages;
            renderPage(pageNum);
        }).catch(err => {
            console.error('Error loading PDF:', err);
            document.getElementById('loading-spinner').classList.add('hidden');
            document.getElementById('error-message').classList.remove('hidden');
            document.getElementById('error-message').innerHTML += `<p class="text-sm mt-2 font-normal">${err.message}</p>`;
        });

        // Button Events
        document.querySelector('#prev-page').addEventListener('click', showPrevPage);
        document.querySelector('#next-page').addEventListener('click', showNextPage);
        
        // Keyboard Events
        document.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowLeft') showPrevPage();
            if (e.key === 'ArrowRight') showNextPage();
        });
        
        // Disable printing using CSS media query hack and JS
        window.onbeforeprint = function() {
            canvas.style.display = 'none';
        };
        window.onafterprint = function() {
            canvas.style.display = 'block';
        };
    </script>
</body>
</html>
