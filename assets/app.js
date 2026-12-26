import './stimulus_bootstrap.js';
/*
* Welcome to your app's main JavaScript file!
*
* This file will be included onto the page via the importmap() Twig function,
* which should already be in your base.html.twig.
*/
import './styles/app.css';
console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');


// レシピ詳細ページ用：材料・調味料の人数調整（1レシピ分のみを想定した、最初のシンプルな版）
document.addEventListener('DOMContentLoaded', function () {
    const decreaseBtn = document.getElementById('decrease-btn');
    const increaseBtn = document.getElementById('increase-btn');
    const personCount = document.getElementById('person-count');
    const quantityElements = document.querySelectorAll('.quantity');

    // ボタンが、このページに、存在するときだけ、動くようにする
    if (!decreaseBtn || !increaseBtn) {
        return;
    }
    const maxPersons = parseInt(increaseBtn.dataset.maxPersons, 10);
    const minPersons = parseInt(decreaseBtn.dataset.minPersons, 10);


    let count = 1;

    function updateQuantities() {
        quantityElements.forEach(function (el) {
            const base = parseFloat(el.closest('li').dataset.baseQuantity);
            el.textContent = (base * count).toFixed(1);
        });
        personCount.textContent = count;
        // ★追加：お気に入り登録フォームの、隠しの入力欄にも人数を入れる
        const personCountInput = document.getElementById('person-count-input');
        if (personCountInput) {
            personCountInput.value = count;
        }
    }
    increaseBtn.addEventListener('click', function () {
        if (count < maxPersons) {
            count++;
            updateQuantities();
        }
    });

    decreaseBtn.addEventListener('click', function () {
        if (count > minPersons) {
            count--;
            updateQuantities();
        }
    });
});

// 買い物リスト作成画面用：複数のレシピが同時に表示されるため、
// 上のシンプル版とは別に、レシピIDごとに独立して動く人数調整を用意する
// Turbo対応（DOMContentLoaded / turbo:load 両方に登録）は、以前学んだ通りのパターン
document.addEventListener('DOMContentLoaded', initShoppingListPersonCounters);
document.addEventListener('turbo:load', initShoppingListPersonCounters);

function initShoppingListPersonCounters() {
    // ページ上にある、id が "increase-btn-" で始まる要素（＝全レシピの「+」ボタン）を、まとめて探す
    const increaseButtons = document.querySelectorAll('[id^="increase-btn-"]');

    // 見つかった「+」ボタンを、1個ずつ処理する。
    // forEach の中で let count を宣言しているので、
    // レシピごとに、それぞれ独立した「人数カウンター」が作られる（お互いに干渉しない）
    increaseButtons.forEach(function (increaseBtn) {
        // ボタンの data-recipe-id 属性（Twig側で埋め込んだ、そのボタンが属するレシピのID）を取り出す
        const recipeId = increaseBtn.dataset.recipeId;

        // 同じレシピIDを持つ「−」ボタンと、人数表示欄を、IDから探す
        const decreaseBtn = document.getElementById('decrease-btn-' + recipeId);
        const personCountSpan = document.getElementById('person-count-' + recipeId);
        // ★追加1-a：手順2で Twig に作った、隠しの入力欄を探す
        const personCountInput = document.getElementById('person-count-input-' + recipeId);

        // 対応する要素が見つからなければ、何もしない（安全策）
        if (!decreaseBtn || !personCountSpan) {
            return;
        }
        // ★ボタンから、人数の上限と下限を取り出す
        const maxPersons = parseInt(increaseBtn.dataset.maxPersons, 10);
        const minPersons = parseInt(decreaseBtn.dataset.minPersons, 10);


        // 画面に表示されている、現在の人数を初期値として読み取る
        // （Favorite.person の値が、Twig側で最初から表示されているので、そこから始める）
        let count = parseInt(personCountSpan.textContent, 10);

        function updateThisRecipe() {
            personCountSpan.textContent = count;
            // ★追加1-b：隠しの入力欄にも、同じ人数を入れる
            // （これで「Valider ma liste」を押したとき、人数がサーバーに届く）
            if (personCountInput) {
                personCountInput.value = count;
            }


            // 「このレシピIDに属する」材料・調味料の <li> だけを探して、分量を再計算する
            // 他のレシピの <li>（別の data-recipe-id を持つもの）には影響しない
            document.querySelectorAll('li[data-recipe-id="' + recipeId + '"]').forEach(function (li) {
                const base = parseFloat(li.dataset.baseQuantity);
                const quantitySpan = li.querySelector('.quantity');
                if (quantitySpan) {
                    quantitySpan.textContent = (base * count).toFixed(1);
                }
            });
        }

        increaseBtn.addEventListener('click', function () {
            if (count < maxPersons) {
                count++;
                updateThisRecipe();
            }
        });

        decreaseBtn.addEventListener('click', function () {
            if (count > minPersons) {
                count--;
                updateThisRecipe();
            }
        });
        // ★追加2：画面を開いた直後に、一度だけ計算する
        // （お気に入りが「2人分」なら、最初から2人分の分量を表示するため）
        updateThisRecipe();
    });
}
// ===== 最近見たレシピのページ（12.4）=====
function initHistoryPage() {
    // ① このページに一覧の入れ物がなければ、何もしない
    const historyList = document.getElementById('history-list');
    if (!historyList) {
        return;
    }

    // ② API に GET を送る → ③ JSON を配列にする
    fetch('/api/history')                                    
        .then((response) => response.json())
        .then((history) => {
            // ④ 空なら、メッセージを見せる
            if (history.length === 0) {
                document.getElementById('history-empty').classList.remove('hidden');
                return;
            }

            // ⑤ 1件ずつ、カードを作って入れる
            history.forEach((item) => {
                const card = document.createElement('a');            // リンクのカード
                card.href = '/recipe/' + item.recipeId;               // レシピのページへ
                card.className = 'block bg-white rounded-2xl shadow-lg p-4';

                if (item.photo) {                                     // 写真があれば
                    const image = document.createElement('img');
                    image.src = item.photo;
                    image.alt = item.name;
                    image.className = 'w-full h-48 object-cover rounded-lg';
                    card.appendChild(image);
                }

                const title = document.createElement('h3');
                title.className = 'font-display mt-2';
                title.textContent = item.name;                       

                const date = document.createElement('p');
                date.className = 'text-xs text-gray-600';
                date.textContent = 'Consultée le ' + new Date(item.viewedAt).toLocaleString('fr-FR');
                card.appendChild(title);
                card.appendChild(date);
                historyList.appendChild(card);
            });
        });
}
document.addEventListener('DOMContentLoaded', initHistoryPage);
document.addEventListener('turbo:load', initHistoryPage);


// ===== レシピのページ：見たことを記録する（12.4）=====
function recordRecipeView() {
    // 記録の印がなければ（ログインしていない、またはレシピのページではない）、何もしない
    const tracker = document.getElementById('recipe-view-tracker');
    if (!tracker || tracker.dataset.sent) {
        return;
    }
    tracker.dataset.sent = 'true';    // 同じページで2回送らないための印

    fetch('/api/history', {
        method: 'POST',                                      
        headers: { 'Content-Type': 'application/json' },       // 「JSON を送ります」という知らせ
        body: JSON.stringify({
            recipeId: parseInt(tracker.dataset.recipeId, 10),     
        }),
    });
}

document.addEventListener('DOMContentLoaded', recordRecipeView);
document.addEventListener('turbo:load', recordRecipeView);

// ===== レシピのページ：♥ の数をリアルタイムで書きかえる（14.4）=====
function listenFavoriteCount() {
    const counter = document.getElementById('favorite-count');
    if (!counter || counter.dataset.listening) {
        return;
    }
    counter.dataset.listening = 'true';     // 同じページで2回つながないための印

    // ハブにつないで、待つ（こちらからは聞きに行かない）
    const eventSource = new EventSource(counter.dataset.mercureUrl);  

    // お知らせが届いたら
    eventSource.onmessage = (event) => {
        const data = JSON.parse(event.data);     // '{"count":5}'（文字）→ { count: 5 }
        counter.textContent = data.count;      
    };
}

document.addEventListener('DOMContentLoaded', listenFavoriteCount);
document.addEventListener('turbo:load', listenFavoriteCount);