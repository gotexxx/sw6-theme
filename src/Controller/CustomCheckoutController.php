<?php

namespace AlviTheme\Controller;

use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Controller\CheckoutController;
use Shopware\Core\Checkout\Cart\SalesChannel\AbstractCartLoadRoute;
use Shopware\Core\Checkout\Cart\SalesChannel\CartService;
use Shopware\Core\Checkout\Customer\SalesChannel\AbstractLogoutRoute;
use Shopware\Core\Checkout\Order\SalesChannel\OrderService;
use Shopware\Core\Checkout\Payment\PaymentProcessor;
use Shopware\Core\Framework\Log\Package;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Controller\StorefrontController;
use Shopware\Storefront\Page\Checkout\Cart\CheckoutCartPageLoader;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPageLoader;
use Shopware\Storefront\Page\Checkout\Finish\CheckoutFinishPageLoader;
use Shopware\Storefront\Page\Checkout\Offcanvas\OffcanvasCartPageLoader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route(defaults: ['_routeScope' => ['storefront']])]
#[Package('storefront')]
class CustomCheckoutController extends CheckoutController
{
    public function __construct(
        private readonly CartService               $cartService,
        private readonly CheckoutCartPageLoader    $cartPageLoader,
        private readonly CheckoutConfirmPageLoader $confirmPageLoader,
        private readonly CheckoutFinishPageLoader  $finishPageLoader,
        private readonly OrderService              $orderService,
        private readonly PaymentProcessor            $paymentService,
        private readonly OffcanvasCartPageLoader   $offcanvasCartPageLoader,
        private readonly SystemConfigService       $config,
        private readonly AbstractLogoutRoute       $logoutRoute,
        private readonly AbstractCartLoadRoute     $cartLoadRoute
    )
    {
        parent::__construct(
            $cartService,
            $cartPageLoader,
            $confirmPageLoader,
            $finishPageLoader,
            $orderService,
            $paymentService,
            $offcanvasCartPageLoader,
            $config,
            $logoutRoute,
            $cartLoadRoute);
    }

    #[Route(path: '/checkout/confirm', name: 'frontend.checkout.confirm.page', options: ['seo' => false], defaults: ['XmlHttpRequest' => true, '_noStore' => true], methods: ['GET'])]
    public function confirmPage(Request $request, SalesChannelContext $context): Response
    {
        if (!$context->getCustomer()) {
            return $this->redirectToRoute('frontend.checkout.register.page');
        }

        if ($this->cartService->getCart($context->getToken(), $context)->getLineItems()->count() === 0) {
            return $this->redirectToRoute('frontend.checkout.cart.page');
        }

        $page = $this->confirmPageLoader->load($request, $context);
        $this->checkZip($page);
        $this->checkForPackStation($page);

        return parent::confirmPage($request, $context);
    }

    #[Route(path: '/checkout/offcanvas', name: 'frontend.cart.offcanvas', options: ['seo' => false], defaults: ['XmlHttpRequest' => true], methods: ['GET'])]
    public function offcanvas(Request $request, SalesChannelContext $context): Response
    {
        $page = $this->offcanvasCartPageLoader->load($request, $context);
        $this->checkZip($page);
        return parent::offcanvas($request, $context);
    }

    protected function checkZip($page): void
    {
        $de_island_zips = [18565, 25845, 25846, 25847, 25849, 25859, 25863, 25869, 25929, 25930, 25931, 25932, 25933,
            25938, 25939, 25940, 25941, 25942, 25946, 25947, 25948, 25949, 25952, 25953, 25954, 25955, 25961, 25962,
            25963, 25964, 25965, 25966, 25967, 25968, 25969, 25970, 25980, 25985, 25986, 25988, 25989, 25990, 25992,
            25993, 25994, 25996, 25997, 25998, 25599, 26465, 26474, 26486, 26548, 26571, 26571, 26579, 26757, 27498,
            27499, 83209, 83256];

        $cart = $page->getCart();

        $zipCode = $cart->getDeliveries()->first()?->getLocation()->getAddress()?->getZipcode();
        if (in_array($zipCode, $de_island_zips)) {
            $this->addFlash('danger', $this->trans('checkout.islandShipping'));
        }
    }

    protected function checkForPackStation($page)
    {
        $street = strtolower(trim($page->getCart()?->getDeliveries()?->getElements()[0]?->getLocation()?->getAddress()?->getStreet(), " _-"));
        $shippingMethodId = $page->getCart()?->getDeliveries()?->getElements()[0]?->getShippingMethod()?->getId();

        if (str_contains($street, 'paketstation')
            || str_contains($street, 'paketshop')
            || str_contains($street, 'packstation')
            || str_contains($street, 'postfiliale')
        ) {
            if ($shippingMethodId == "018ed183799a73ee93dc3cb4e9bb51b8") {
                $this->addFlash("danger", $this->trans("checkout.packstationAlert"));
            }
        }
    }
}
