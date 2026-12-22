    @push('scripts')
        <script>
            document.addEventListener("DOMContentLoaded", () => {
                if (!window.Quill) {
                    document.querySelector('#editor').hidden = true;
                    document.querySelector('#content').hidden = false;
                    document.querySelector('#fallback').hidden = false;
                    return;
                }
                const BlockEmbed = Quill.import('blots/block/embed');
                const Delta = Quill.import('delta');

                // ✅ Custom blot สำหรับ iframe
                class IframeBlot extends BlockEmbed {
                    static create(value) {
                        const node = super.create();
                        node.setAttribute('src', value);
                        node.setAttribute('frameborder', '0');
                        node.setAttribute('allowfullscreen', true);
                        node.classList.add('mx-auto', 'my-4', 'rounded-md');
                        node.style.width = '100%';
                        node.style.minHeight = '400px';
                        node.style.display = 'block';
                        return node;
                    }
                    static value(node) {
                        return node.getAttribute('src');
                    }
                }
                IframeBlot.blotName = 'iframe';
                IframeBlot.tagName = 'iframe';
                Quill.register(IframeBlot, true);

                // ✅ สร้าง editor
                const quill = new Quill('#editor', {
                    theme: 'snow',
                    placeholder: 'พิมพ์เนื้อหาข่าวที่นี่...',
                    modules: {
                        toolbar: [
                            ['bold', 'italic', 'underline', 'strike'],
                            [{
                                list: 'ordered'
                            }, {
                                list: 'bullet'
                            }],
                            ['link', 'image'], // <-- เพิ่มปุ่ม image
                            [{
                                align: []
                            }],
                            ['clean']
                        ],
                        clipboard: {
                            matchVisual: false
                        }
                    }
                });

                // ✅ อนุญาต paste iframe
                quill.clipboard.addMatcher(Node.ELEMENT_NODE, (node, delta) => {
                    if (node.tagName === 'IFRAME') {
                        const src = node.getAttribute('src');
                        return new Delta().insert({
                            iframe: src
                        });
                    }
                    return delta;
                });

                // ✅ อนุญาตรูปภาพ ปรับ event listener สำหรับ paste/drop
                // Remove the previous e.preventDefault() alerts for images

                // ✅ ตรวจจับ YouTube / Facebook links (เดิม)
                quill.root.addEventListener('paste', (e) => {
                    const text = (e.clipboardData || window.clipboardData).getData('text');



                    if (text.match(/drive\.google\.com\/drive\/folders/)) {
                        const folderId = text.split('/folders/')[1].split('?')[0];
                        const embedUrl = `https://drive.google.com/embeddedfolderview?id=${folderId}#list`;
                        const range = quill.getSelection(true);
                        quill.insertEmbed(range.index, 'iframe', embedUrl, Quill.sources.USER);
                        quill.setSelection(range.index + 1);
                        return;
                    }


                    // YouTube
                    if (text.match(/(youtube\.com|youtu\.be)/)) {
                        e.preventDefault();
                        let videoId = '';
                        if (text.includes('youtu.be')) {
                            videoId = text.split('youtu.be/')[1].split(/[?&]/)[0];
                        } else if (text.includes('v=')) {
                            videoId = text.split('v=')[1].split('&')[0];
                        }
                        const embedUrl = `https://www.youtube.com/embed/${videoId}`;
                        const range = quill.getSelection(true);
                        quill.insertEmbed(range.index, 'iframe', embedUrl, Quill.sources.USER);
                        quill.setSelection(range.index + 1);
                        return;
                    }

                    // Facebook
                    if (text.match(/facebook\.com/)) {
                        e.preventDefault();
                        const encoded = encodeURIComponent(text);
                        let embedUrl = '';
                        if (text.includes('/watch') || text.includes('/videos/')) {
                            embedUrl =
                                `https://www.facebook.com/plugins/video.php?href=${encoded}&show_text=false&width=500`;
                        } else {
                            embedUrl =
                                `https://www.facebook.com/plugins/post.php?href=${encoded}&show_text=true&width=500`;
                        }
                        const range = quill.getSelection(true);
                        quill.insertEmbed(range.index, 'iframe', embedUrl, Quill.sources.USER);
                        quill.setSelection(range.index + 1);
                        return;
                    }
                });

                // ✅ Sync ก่อน submit
                window.syncQuillContent = function() {
                    document.querySelector('#content').value = quill.root.innerHTML.trim();
                    return true;
                };
            });
        </script>
    @endpush
