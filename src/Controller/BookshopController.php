<?php

namespace App\Controller;

use App\Entity\Book;
use App\Entity\Customer;
use App\Entity\Order;
use App\Entity\OrderItem;
use App\Repository\BookRepository;
use App\Repository\CustomerRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class BookshopController extends AbstractController
{
    #[Route('/', name: 'app_bookshop')]
    public function index(
        CustomerRepository $customerRepository,
        BookRepository $bookRepository
    ): Response {
        // 1. Список людей и сколько раз каждый покупал
        $customersWithOrderCount = $customerRepository->getCustomersWithOrderCount();
        
        // 2. Три самых жирных клиента
        $topCustomers = $customerRepository->getTopCustomersBySpending(3);
        
        // 3. Средняя сумма покупки
        $averageOrderValue = $customerRepository->getAverageOrderValue();
        
        // 4. Самая дорогая книга
        $mostExpensiveBook = $bookRepository->findMostExpensiveBook();

        return $this->render('bookshop/index.html.twig', [
            'customers_with_order_count' => $customersWithOrderCount,
            'top_customers' => $topCustomers,
            'average_order_value' => $averageOrderValue,
            'most_expensive_book' => $mostExpensiveBook,
        ]);
    }

    #[Route('/add-sample-data', name: 'app_add_sample_data')]
    public function addSampleData(EntityManagerInterface $entityManager): Response
    {
        // Создаем тестовые данные
        $this->createSampleData($entityManager);

        $this->addFlash('success', 'Тестовые данные добавлены!');
        return $this->redirectToRoute('app_bookshop');
    }

    private function createSampleData(EntityManagerInterface $entityManager): void
    {
        // Создаем книги
        $books = [
            ['Война и мир', 850.50],
            ['Преступление и наказание', 450.00],
            ['Мастер и Маргарита', 620.75],
            ['1984', 380.25],
            ['Золотой том', 2500.00],
            ['Гарри Поттер', 950.00],
            ['Властелин колец', 1100.00],
            ['Маленький принц', 290.50],
        ];

        $bookEntities = [];
        foreach ($books as $bookData) {
            $book = new Book();
            $book->setTitle($bookData[0]);
            $book->setPrice($bookData[1]);
            $entityManager->persist($book);
            $bookEntities[] = $book;
        }

        // Создаем клиентов
        $customers = [
            ['Иван Иванов', 'ivan@example.com'],
            ['Петр Петров', 'petr@example.com'],
            ['Мария Сидорова', 'maria@example.com'],
            ['Анна Козлова', 'anna@example.com'],
        ];

        $customerEntities = [];
        foreach ($customers as $customerData) {
            $customer = new Customer();
            $customer->setName($customerData[0]);
            $customer->setEmail($customerData[1]);
            $entityManager->persist($customer);
            $customerEntities[] = $customer;
        }

        // Создаем заказы
        $orders = [
            [0, [0, 1, 2]], // Иван покупает первые 3 книги
            [0, [3, 4]],    // Иван покупает еще 2 книги
            [1, [4, 5]],    // Петр покупает дорогие книги
            [1, [0, 6]],    // Петр покупает еще
            [2, [1, 3, 7]], // Мария покупает книги
            [3, [4]],       // Анна покупает золотой том
            [3, [2, 5]],    // Анна покупает еще
            [3, [0, 1, 6]], // Анна - постоянный клиент
        ];

        foreach ($orders as $orderData) {
            $order = new Order();
            $order->setCustomer($customerEntities[$orderData[0]]);
            
            foreach ($orderData[1] as $bookIndex) {
                $orderItem = new OrderItem();
                $orderItem->setBook($bookEntities[$bookIndex]);
                $orderItem->setQuantity(rand(1, 3)); // Случайное количество от 1 до 3
                $order->addOrderItem($orderItem);
            }
            
            $entityManager->persist($order);
        }

        $entityManager->flush();
    }
}